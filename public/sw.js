/*
 * Tazkartak service worker — deliberately minimal and safety-first.
 *
 * This marketplace handles money, escrow, auth and private ticket PDFs, so the
 * worker NEVER caches anything that could leak another user's content or serve
 * a stale CSRF token:
 *   - only same-origin GET requests are ever touched;
 *   - HTML navigations are always network-first (never cached), with an offline
 *     fallback page only;
 *   - the cache is limited to hashed Vite build assets, self-hosted fonts and
 *     the app icons — all static/immutable;
 *   - everything else (Livewire endpoints, payment callbacks, PDFs, admin) is
 *     passed straight to the network, untouched.
 *
 * Bump CACHE_VERSION to invalidate the static cache on deploy.
 */
const CACHE_VERSION = 'tzk-v1';
const OFFLINE_URL = '/offline.html';

const PRECACHE = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/manifest.webmanifest',
];

// Path prefixes that are safe to cache (static + content-hashed or immutable).
const STATIC_PREFIXES = ['/build/', '/fonts/', '/icons/'];
const STATIC_FILES = ['/favicon.ico', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

function isStatic(url) {
    return STATIC_PREFIXES.some((p) => url.pathname.startsWith(p))
        || STATIC_FILES.includes(url.pathname);
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Only ever handle same-origin GET. Everything else hits the network as-is.
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // HTML navigations: network-first, offline fallback only. Never cached
    // (keeps CSRF tokens, auth state and per-user content fresh).
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Static, immutable assets: cache-first with background refresh.
    if (isStatic(url)) {
        event.respondWith(
            caches.open(CACHE_VERSION).then(async (cache) => {
                const cached = await cache.match(request);
                const network = fetch(request).then((resp) => {
                    if (resp && resp.ok && resp.type === 'basic') cache.put(request, resp.clone());
                    return resp;
                }).catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // Anything else (Livewire, PDFs, payments, admin, API): untouched network.
});

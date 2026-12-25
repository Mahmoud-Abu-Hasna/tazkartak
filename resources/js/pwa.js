import QRCode from 'qrcode';

// PWA install wiring — "download the app" from the footer.
//
// Captures the browser's install prompt and exposes a small Alpine store
// (`$store.pwa`) the footer uses. On Android/desktop the store buttons fire the
// native install prompt; on iOS/Safari (no prompt API) they open a short
// "Add to Home Screen" instructions modal. The promo card hides once installed.

let deferredPrompt = null;

// Must be registered early — the event can fire before Alpine boots.
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    const store = window.Alpine && window.Alpine.store('pwa');
    if (store) store.canInstall = true;
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    const store = window.Alpine && window.Alpine.store('pwa');
    if (store) {
        store.canInstall = false;
        store.installed = true;
        store.showIosHelp = false;
    }
});

function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function isIOS() {
    const ua = window.navigator.userAgent || '';
    return /iphone|ipad|ipod/i.test(ua)
        // iPadOS 13+ reports as Macintosh but is touch-capable.
        || (/Macintosh/.test(ua) && typeof document !== 'undefined' && 'ontouchend' in document);
}

document.addEventListener('alpine:init', () => {
    window.Alpine.store('pwa', {
        canInstall: !!deferredPrompt,
        installed: isStandalone(),
        isIOS: isIOS() && !isStandalone(),
        showIosHelp: false,

        // Wired to both footer store buttons.
        async install() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                try { await deferredPrompt.userChoice; } catch (_) { /* ignore */ }
                deferredPrompt = null;
                this.canInstall = false;
                return;
            }
            // No native prompt available (iOS, or already dismissed this session):
            // show the manual "Add to Home Screen" guidance.
            this.showIosHelp = true;
        },

        closeIosHelp() { this.showIosHelp = false; },
    });
});

// Render a real QR code (footer promo) pointing at this site's current origin,
// so a phone camera opens the site and can then install it. Fully local — no
// external QR service — and so correct for whatever domain the app is deployed on.
function renderInstallQr() {
    const el = document.getElementById('app-install-qr');
    if (!el || el.dataset.rendered === '1') return;
    const url = window.location.origin + '/?source=qr';
    QRCode.toCanvas(url, { width: 220, margin: 1, color: { dark: '#241442', light: '#ffffff' } })
        .then((canvas) => {
            canvas.setAttribute('class', 'h-full w-full rounded-md');
            el.innerHTML = '';
            el.appendChild(canvas);
            el.dataset.rendered = '1';
        })
        .catch(() => { /* leave the placeholder in place */ });
}

document.addEventListener('DOMContentLoaded', renderInstallQr);
// The footer survives wire:navigate but the body morph can drop the canvas.
document.addEventListener('livewire:navigated', () => {
    const el = document.getElementById('app-install-qr');
    if (el) delete el.dataset.rendered;
    renderInstallQr();
});

// Register the service worker (installability + offline fallback).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => { /* non-fatal */ });
    });
}

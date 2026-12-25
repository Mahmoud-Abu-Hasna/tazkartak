@php($locale = app()->getLocale())
<!DOCTYPE html>
<html
    lang="{{ $locale }}"
    dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
    class="scroll-smooth"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <meta name="description" content="{{ $description ?? __('seo.default') }}">

    {{-- PWA: installable "download as app" (manifest + icons + theme). --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#241442">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/icons/icon-192.png" sizes="192x192">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon-180.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">

    {{-- Material Symbols — self-hosted + preloaded; @font-face in resources/css/app.css. --}}
    <link rel="preload" href="/fonts/material-symbols-outlined.woff2" as="font" type="font/woff2" crossorigin>
    <script>
        document.documentElement.classList.add('ms-loading');
        (function () {
            function reveal() { document.documentElement.classList.remove('ms-loading'); }
            if (document.fonts && document.fonts.load) {
                document.fonts.load("24px 'Material Symbols Outlined'").then(reveal).catch(reveal);
                setTimeout(reveal, 4000);
            } else { reveal(); }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-on-surface antialiased pb-24 lg:pb-0">
    <x-header />

    <main class="mx-auto w-full max-w-7xl px-margin-mobile py-space-lg md:px-margin">
        {{ $slot }}
    </main>

    <x-footer />

    {{-- Mobile/tablet bottom navigation (hidden on lg+). --}}
    <x-bottom-nav />
</body>
</html>

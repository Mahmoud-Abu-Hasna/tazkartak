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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-indigo-brand-50 font-sans text-indigo-brand-900 antialiased">
    <x-header />

    <main class="mx-auto w-full max-w-7xl px-4 py-8">
        {{ $slot }}
    </main>

    <x-footer />
</body>
</html>

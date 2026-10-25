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
    {{-- Material Symbols — icon set used by the Stitch-generated screens. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-on-surface antialiased">
    <x-header />

    <main class="mx-auto w-full max-w-7xl px-margin-mobile py-space-lg md:px-margin">
        {{ $slot }}
    </main>

    <x-footer />
</body>
</html>

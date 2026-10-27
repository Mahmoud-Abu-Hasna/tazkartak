@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('admin.title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface-container-low font-sans text-on-surface antialiased">
<div x-data="{ sidebar: false }" class="flex min-h-screen">
    {{-- Sidebar (Metronic-style fixed rail) --}}
    <aside class="fixed inset-y-0 z-40 flex w-64 flex-col border-e border-surface-variant/60 bg-surface-container-lowest transition-transform lg:static lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : (document.dir === 'rtl' ? 'translate-x-full' : '-translate-x-full')"
           x-cloak>
        <div class="flex h-16 items-center gap-space-sm border-b border-surface-variant/60 px-space-md">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-container text-on-primary">
                <span class="material-symbols-outlined text-[20px]">shield_person</span>
            </div>
            <div class="flex flex-col leading-none">
                <span class="text-title-md font-title-md font-bold text-primary-container">{{ __('layout.brand') }}</span>
                <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.title') }}</span>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto p-space-sm">
            @php($nav = [
                ['admin.dashboard', 'dashboard', 'nav_dashboard'],
                ['admin.listings', 'fact_check', 'nav_listings'],
                ['admin.orders', 'receipt_long', 'nav_orders'],
                ['admin.disputes', 'gavel', 'nav_disputes'],
                ['admin.events', 'confirmation_number', 'nav_events'],
                ['admin.countries', 'public', 'nav_countries'],
                ['admin.places', 'location_city', 'nav_places'],
                ['admin.users', 'group', 'nav_users'],
            ])
            <ul class="flex flex-col gap-1">
                @foreach ($nav as [$route, $icon, $key])
                    @if (Route::has($route))
                        @php($active = request()->routeIs($route.'*'))
                        <li>
                            <a href="{{ route($route) }}" wire:navigate
                               class="flex items-center gap-space-sm rounded-xl px-space-md py-2.5 text-body-md font-body-md transition-colors {{ $active ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                                <span class="material-symbols-outlined text-[22px]">{{ $icon }}</span>
                                <span>{{ __('admin.'.$key) }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <div class="border-t border-surface-variant/60 p-space-sm">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-space-sm rounded-xl px-space-md py-2.5 text-body-md font-body-md text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">
                <span class="material-symbols-outlined text-[22px]">storefront</span>{{ __('admin.view_site') }}
            </a>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col lg:ms-0">
        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-space-md border-b border-surface-variant/60 bg-surface-container-lowest px-space-md">
            <div class="flex items-center gap-space-sm">
                <button type="button" @click="sidebar = !sidebar" class="flex h-10 w-10 items-center justify-center rounded-lg text-on-surface hover:bg-surface-container lg:hidden">
                    <span class="material-symbols-outlined text-[24px]">menu</span>
                </button>
                <h1 class="text-title-md font-title-md font-bold text-on-surface">{{ $header ?? ($title ?? __('admin.title')) }}</h1>
            </div>
            <div class="flex items-center gap-space-sm">
                <a href="{{ route('locale.switch', $locale === 'ar' ? 'en' : 'ar') }}" class="rounded-lg px-2 py-1.5 text-label-md font-label-md font-bold text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">{{ $locale === 'ar' ? 'EN' : 'ع' }}</a>
                <div class="flex items-center gap-space-xs rounded-xl bg-surface-container px-3 py-1.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-primary text-on-primary"><span class="material-symbols-outlined text-[16px]">person</span></span>
                    <span class="hidden text-label-md font-label-md font-semibold text-on-surface sm:inline">{{ auth()->user()->name }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex h-10 w-10 items-center justify-center rounded-lg text-error hover:bg-error-container/40" aria-label="{{ __('layout.header.logout') }}">
                        <span class="material-symbols-outlined text-[22px]">logout</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-space-md lg:p-space-lg">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>

@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('admin.title') }}</title>
    <meta name="description" content="{{ $description ?? __('seo.admin') }}">
    <meta name="robots" content="noindex,nofollow">
    {{-- Favicon — same brand mark as the public site. --}}
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/icons/icon-192.png" sizes="192x192">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon-180.png">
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
<body class="min-h-screen bg-surface-container-low font-sans text-on-surface antialiased">
<div x-data="{ sidebar: false }" class="flex min-h-screen">
    {{-- Sidebar (Metronic-style fixed rail) --}}
    <aside class="fixed inset-y-0 z-40 flex w-64 flex-col border-e border-surface-variant/60 bg-surface-container-lowest transition-transform lg:static lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : (document.dir === 'rtl' ? 'translate-x-full' : '-translate-x-full')"
           x-cloak>
        <div class="flex h-16 items-center gap-space-sm border-b border-surface-variant/60 px-space-md">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-container text-on-primary shadow-sm">
                <span aria-hidden="true" class="material-symbols-outlined text-[20px]" style="font-variation-settings:'FILL' 1;">shield_person</span>
            </div>
            <div class="flex min-w-0 flex-1 flex-col leading-tight">
                <span class="truncate text-title-md font-title-md font-bold text-primary-container">{{ __('layout.brand') }}</span>
                <span class="truncate text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.title') }}</span>
            </div>
            <button type="button" @click="sidebar = false" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-on-surface-variant hover:bg-surface-container lg:hidden" aria-label="{{ __('admin.close_menu') }}">
                <span aria-hidden="true" class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-space-sm py-space-md" aria-label="{{ __('admin.title') }}">
            @php($navGroups = [
                'nav_group_overview' => [
                    ['admin.dashboard', 'dashboard', 'nav_dashboard', 'view-dashboard'],
                    ['admin.reports', 'assessment', 'nav_reports', 'view-reports'],
                ],
                'nav_group_marketplace' => [
                    ['admin.listings', 'fact_check', 'nav_listings', 'view-listings'],
                    ['admin.orders', 'receipt_long', 'nav_orders', 'view-orders'],
                    ['admin.disputes', 'gavel', 'nav_disputes', 'view-disputes'],
                    ['admin.refunds', 'currency_exchange', 'nav_refunds', 'view-refunds'],
                    ['admin.payment-methods', 'payments', 'nav_payment_methods', 'view-payment-methods'],
                    ['admin.manual-payments', 'price_check', 'nav_manual_payments', 'view-manual-payments'],
                    ['admin.coupons', 'sell', 'nav_coupons', 'view-coupons'],
                ],
                'nav_group_catalog' => [
                    ['admin.events', 'confirmation_number', 'nav_events', 'view-events'],
                    ['admin.categories', 'category', 'nav_categories', 'view-categories'],
                    ['admin.geography', 'public', 'nav_geography', 'view-geography'],
                    ['admin.places', 'location_city', 'nav_places', 'view-places'],
                ],
                'nav_group_people' => [
                    ['admin.users', 'group', 'nav_users', 'view-users'],
                    ['admin.roles', 'admin_panel_settings', 'nav_roles', 'manage-roles'],
                    ['admin.contact-messages', 'mail', 'nav_contact_messages', 'view-contact-messages'],
                ],
            ])
            <div class="flex flex-col gap-space-lg">
                @foreach ($navGroups as $groupKey => $groupItems)
                    @php($visible = array_filter($groupItems, fn ($i) => Route::has($i[0]) && auth()->user()->can($i[3] ?? '')))
                    @continue(empty($visible))
                    <div>
                        <p class="mb-space-xs px-space-md text-label-sm font-label-sm font-bold uppercase tracking-wider text-on-surface-variant">{{ __('admin.'.$groupKey) }}</p>
                        <ul class="flex flex-col gap-1">
                            @foreach ($visible as $navItem)
                                @php([$route, $icon, $key] = $navItem)
                                @php($active = request()->routeIs($route.'*'))
                                <li>
                                    <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif
                                       class="group relative flex items-center gap-space-sm rounded-xl px-space-md py-2.5 text-body-md font-body-md transition-colors {{ $active ? 'bg-primary-container text-on-primary font-semibold shadow-sm before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-secondary-container' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' }}">
                                        <span aria-hidden="true" class="material-symbols-outlined text-[22px] {{ $active ? '' : 'group-hover:text-primary-container' }}" @if ($active) style="font-variation-settings:'FILL' 1;" @endif>{{ $icon }}</span>
                                        <span class="truncate">{{ __('admin.'.$key) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </nav>

        <div class="border-t border-surface-variant/60 p-space-sm">
            <a href="{{ route('home') }}" wire:navigate class="group flex items-center gap-space-sm rounded-xl px-space-md py-2.5 text-body-md font-body-md text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">
                <span aria-hidden="true" class="material-symbols-outlined text-[22px] group-hover:text-primary-container">storefront</span>
                <span class="flex-1">{{ __('admin.view_site') }}</span>
                <span aria-hidden="true" class="material-symbols-outlined text-[18px] opacity-60 rtl:-scale-x-100">north_east</span>
            </a>
        </div>
    </aside>

    {{-- Backdrop for the mobile off-canvas sidebar --}}
    <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-primary/40 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topbar (Metronic-style toolbar) --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-space-md border-b border-surface-variant/60 bg-surface-container-lowest/95 px-space-md backdrop-blur">
            <div class="flex min-w-0 items-center gap-space-sm">
                <button type="button" @click="sidebar = !sidebar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-on-surface hover:bg-surface-container lg:hidden" aria-label="{{ __('admin.open_menu') }}">
                    <span aria-hidden="true" class="material-symbols-outlined text-[24px]">menu</span>
                </button>
                @php($pageTitle = $header ?? ($title ?? __('admin.title')))
                <div class="flex min-w-0 flex-col leading-tight">
                    <h1 class="truncate text-title-md font-title-md font-bold text-on-surface">{{ $pageTitle }}</h1>
                    <p class="hidden truncate text-label-md font-label-md text-on-surface-variant sm:block">{{ __('admin.title') }} <span class="mx-1 opacity-60">/</span> {{ $pageTitle }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-space-sm">
                <a href="{{ route('locale.switch', $locale === 'ar' ? 'en' : 'ar') }}" class="rounded-xl px-3 py-2 text-label-md font-label-md font-bold text-on-surface-variant transition-colors hover:bg-surface-container hover:text-on-surface">{{ $locale === 'ar' ? 'EN' : 'ع' }}</a>

                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                            class="flex items-center gap-space-sm rounded-xl bg-surface-container py-1 ps-1 pe-3 transition-colors hover:bg-surface-container-high">
                        <span class="sr-only">{{ __('admin.account_menu') }}</span>
                        <span aria-hidden="true" class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container text-label-md font-label-md font-bold uppercase text-on-primary">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        <span class="hidden max-w-[10rem] truncate text-label-md font-label-md font-semibold text-on-surface sm:inline">{{ auth()->user()->name }}</span>
                        <span aria-hidden="true" class="material-symbols-outlined text-[18px] text-on-surface-variant transition-transform" :class="open && 'rotate-180'">expand_more</span>
                    </button>

                    <div x-show="open" x-cloak x-transition.origin.top
                         class="absolute end-0 mt-space-sm w-60 overflow-hidden rounded-2xl border border-surface-variant/60 bg-surface-container-lowest shadow-ambient" role="menu">
                        <div class="border-b border-surface-variant/60 px-space-md py-space-sm">
                            <p class="truncate text-body-md font-body-md font-semibold text-on-surface">{{ auth()->user()->name }}</p>
                            <p class="truncate text-label-md font-label-md text-on-surface-variant">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="p-space-xs">
                            <a href="{{ route('home') }}" wire:navigate role="menuitem" class="flex items-center gap-space-sm rounded-xl px-space-md py-2.5 text-body-md font-body-md text-on-surface transition-colors hover:bg-surface-container">
                                <span aria-hidden="true" class="material-symbols-outlined text-[20px] text-on-surface-variant">storefront</span>{{ __('admin.view_site') }}
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem" class="flex w-full items-center gap-space-sm rounded-xl px-space-md py-2.5 text-start text-body-md font-body-md text-error transition-colors hover:bg-error-container/40">
                                    <span aria-hidden="true" class="material-symbols-outlined text-[20px]">logout</span>{{ __('layout.header.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-space-md lg:p-space-lg">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>

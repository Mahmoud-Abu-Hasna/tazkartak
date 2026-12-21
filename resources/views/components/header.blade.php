@php($locale = app()->getLocale())
{{-- Unified header — present on every screen (handoff-brief rule), adapted from the Stitch design. --}}
<header class="sticky top-0 z-50 border-b border-surface-variant/50 bg-surface-container-lowest shadow-[0_1px_8px_rgba(36,20,66,0.04)]">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-space-md px-margin-mobile md:px-margin lg:h-20">
        {{-- Logo + trust + location --}}
        <div class="flex shrink-0 items-center gap-space-md">
            <a href="{{ route('home') }}" wire:navigate class="group flex items-center gap-space-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-container shadow-sm transition-transform group-hover:scale-105">
                    <span class="material-symbols-outlined text-[24px] text-orange-brand-text">confirmation_number</span>
                </div>
                <div class="flex flex-col {{ $locale === 'ar' ? 'text-right' : 'text-left' }}">
                    <span class="text-title-md font-title-md font-bold leading-none text-primary-container">{{ __('layout.brand') }}</span>
                    <span class="mt-1 text-label-sm font-label-sm font-medium text-on-surface-variant">{{ __('layout.header.brand_tagline') }}</span>
                </div>
            </a>

            <span class="hidden h-6 w-px bg-surface-variant lg:block"></span>

            <span class="hidden items-center gap-1.5 rounded-full bg-surface-container-low px-2.5 py-1 text-label-sm font-label-sm font-semibold text-on-tertiary-fixed-variant lg:inline-flex">
                <span class="material-symbols-outlined text-[16px]">verified</span>
                <span>{{ __('layout.header.verified') }}</span>
            </span>

            {{-- Country + city switcher (desktop placement). --}}
            <x-region-select class="hidden lg:block" />
        </div>

        {{-- Centered search --}}
        <form action="{{ route('search') }}" method="GET" class="relative mx-space-sm hidden max-w-xl flex-1 items-center lg:flex">
            <span class="material-symbols-outlined pointer-events-none absolute {{ $locale === 'ar' ? 'right-3.5' : 'left-3.5' }} text-[20px] text-outline">search</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('layout.header.search_placeholder') }}"
                   class="h-11 w-full rounded-xl bg-surface-container-low {{ $locale === 'ar' ? 'pr-11 pl-4' : 'pl-11 pr-4' }} text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
        </form>

        {{-- Actions --}}
        <div class="flex shrink-0 items-center gap-space-sm">
            <a href="{{ route('sell') }}" wire:navigate
               class="hidden h-11 items-center gap-space-xs rounded-xl bg-orange-brand-cta px-space-md text-title-md font-title-md font-bold text-on-secondary shadow-sm transition-all hover:bg-secondary active:scale-95 lg:flex lg:px-space-lg">
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>{{ __('layout.header.sell_ticket') }}</span>
            </a>

            <span class="hidden rounded-lg px-2 py-1.5 text-label-md font-label-md font-semibold text-on-surface-variant lg:inline-block">{{ $ctxCurrency }}</span>

            {{-- Region switcher (mobile/tablet placement — slim bar). --}}
            <x-region-select :compact="true" class="lg:hidden" />

            <a href="{{ route('locale.switch', $locale === 'ar' ? 'en' : 'ar') }}"
               class="inline-block rounded-lg px-2 py-1.5 text-label-md font-label-md font-bold text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-on-surface">
                {{ $locale === 'ar' ? 'EN' : 'ع' }}
            </a>

            <span class="hidden h-6 w-px bg-surface-variant lg:block"></span>

            {{-- Account (desktop only — mobile uses the bottom nav) --}}
            @auth
                <div x-data="{ open: false }" class="relative hidden lg:block">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                            class="flex items-center gap-space-xs rounded-xl p-1 transition-colors hover:bg-surface-container-low sm:px-2.5 sm:py-1.5"
                            aria-haspopup="true" :aria-expanded="open">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-on-primary">
                            <span class="material-symbols-outlined text-[18px]">person</span>
                        </span>
                        <span class="hidden text-label-md font-label-md font-semibold text-on-surface md:inline">{{ auth()->user()->name }}</span>
                    </button>
                    <div x-show="open" x-cloak x-transition
                         class="absolute {{ $locale === 'ar' ? 'start-0' : 'end-0' }} z-50 mt-2 w-48 overflow-hidden rounded-xl bg-surface-container-lowest shadow-ambient-lg ring-1 ring-surface-variant/60">
                        <a href="{{ route('dashboard') }}" wire:navigate class="block px-4 py-3 text-body-md font-body-md text-on-surface hover:bg-surface-container-low">{{ __('layout.header.dashboard') }}</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" wire:navigate class="flex items-center gap-2 px-4 py-3 text-body-md font-body-md text-primary-container hover:bg-surface-container-low">
                                <span class="material-symbols-outlined text-[18px]">shield_person</span>{{ __('layout.header.admin') }}
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-3 text-start text-body-md font-body-md text-error hover:bg-error-container/40">{{ __('layout.header.logout') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" wire:navigate class="hidden h-9 items-center gap-1 rounded-lg px-3 text-label-md font-label-md font-semibold text-on-surface transition-colors hover:bg-surface-container-low lg:flex">
                    <span class="material-symbols-outlined text-[18px]">person</span>
                    <span>{{ __('layout.header.login') }}</span>
                </a>
                <a href="{{ route('register') }}" wire:navigate class="hidden h-9 items-center rounded-lg bg-surface-container-high px-3 text-label-md font-label-md font-bold text-primary-container transition-colors hover:bg-surface-container-highest lg:flex">{{ __('layout.header.register') }}</a>
            @endauth
        </div>
    </div>

    {{-- Category sub-nav (desktop) --}}
    @if ($ctxCategories->isNotEmpty())
        <nav class="hidden border-t border-surface-variant/40 bg-surface-container-lowest lg:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-space-md overflow-x-auto px-margin py-2">
                <div class="flex items-center gap-space-md whitespace-nowrap">
                    <a href="{{ route('home') }}" wire:navigate class="py-1 text-body-md font-medium text-on-surface transition-colors hover:text-secondary-container">{{ __('layout.header.all_events') }}</a>
                    @foreach ($ctxCategories->take(6) as $category)
                        <a href="{{ route('category', $category->slug) }}" wire:navigate class="py-1 text-body-md font-medium text-on-surface-variant transition-colors hover:text-secondary-container">{{ $category->name }}</a>
                    @endforeach
                    @if ($ctxCategories->count() > 6)
                        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                            <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" aria-label="{{ __('layout.header.more_categories_label') }}"
                                    class="flex items-center gap-1 py-1 text-body-md font-medium text-on-surface-variant transition-colors hover:text-secondary-container" :class="open && 'text-orange-brand-text'">
                                <span>{{ __('layout.header.more_categories') }}</span>
                                <span aria-hidden="true" class="material-symbols-outlined text-[18px] transition-transform" :class="open && 'rotate-180'">expand_more</span>
                            </button>
                            <div x-show="open" x-cloak x-transition.origin.top role="menu" aria-label="{{ __('layout.header.more_categories_label') }}"
                                 class="absolute start-0 top-full z-50 mt-space-sm max-h-80 w-56 overflow-y-auto rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-xs shadow-ambient">
                                @foreach ($ctxCategories->slice(6) as $category)
                                    <a href="{{ route('category', $category->slug) }}" wire:navigate role="menuitem" class="block rounded-xl px-space-md py-2.5 text-body-md font-body-md text-on-surface transition-colors hover:bg-surface-container hover:text-secondary-container">{{ $category->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
                <a href="{{ route('home') }}" wire:navigate class="flex shrink-0 items-center gap-1 whitespace-nowrap py-1 text-body-md font-bold text-orange-brand-text transition-colors hover:text-secondary">
                    <span class="material-symbols-outlined text-[18px]">local_fire_department</span>
                    <span>{{ __('layout.header.exclusive_deals') }}</span>
                </a>
            </div>
        </nav>
    @endif
</header>

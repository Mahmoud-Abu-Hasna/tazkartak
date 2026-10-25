@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-xl py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-container to-primary p-space-lg text-on-primary shadow-xl sm:p-space-xl">
        <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-secondary-container/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 right-1/4 h-80 w-80 rounded-full bg-primary-fixed-dim/20 blur-3xl"></div>
        <div class="relative z-10 flex max-w-2xl flex-col gap-space-sm">
            <div class="inline-flex w-fit items-center gap-space-xs rounded-full bg-surface-container-lowest/10 px-3 py-1 text-label-md font-label-md font-bold text-secondary-fixed backdrop-blur-md">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>{{ __('browse.home.hero_badge') }}</span>
            </div>
            <h1 class="text-display-hero-mobile font-display-hero-mobile font-bold leading-tight sm:text-display-hero sm:font-display-hero">{{ __('browse.home.hero_title') }}</h1>
            <p class="max-w-xl text-body-lg font-body-lg leading-relaxed text-surface-variant">{{ __('browse.home.hero_subtitle') }}</p>
            <div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
                <a href="{{ route('search') }}" wire:navigate class="flex h-12 items-center gap-space-xs rounded-xl bg-secondary-container px-space-lg text-title-md font-title-md font-bold text-on-secondary shadow-md transition-all hover:bg-secondary active:scale-95">
                    <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('browse.home.browse_cta') }}
                </a>
                <a href="{{ auth()->check() ? '#' : route('login') }}" @guest wire:navigate @endguest class="flex h-12 items-center gap-space-xs rounded-xl border border-surface-variant/30 bg-on-primary/10 px-space-lg text-title-md font-title-md font-bold text-on-primary transition-all hover:bg-on-primary/20 active:scale-95">
                    <span class="material-symbols-outlined text-[20px]">sell</span>{{ __('layout.header.sell_ticket') }}
                </a>
            </div>
        </div>
    </section>

    {{-- Categories grid --}}
    @if ($categories->isNotEmpty())
        <section class="flex flex-col gap-space-md">
            <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.home.categories') }}</h2>
            <div class="grid grid-cols-2 gap-space-md sm:grid-cols-3 lg:grid-cols-4">
                @php($catIcons = ['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'])
                @foreach ($categories as $category)
                    <a href="{{ route('category', $category->slug) }}" wire:navigate
                       class="group flex items-center gap-space-md rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm transition-all hover:shadow-md">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-surface-container-high text-primary-container transition-colors group-hover:bg-primary-container group-hover:text-on-primary">
                            <span class="material-symbols-outlined text-[26px]">{{ $catIcons[$category->slug] ?? 'confirmation_number' }}</span>
                        </div>
                        <span class="text-title-md font-title-md font-bold text-on-surface">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="flex flex-col gap-space-md">
            <div class="flex items-end justify-between">
                <h2 class="flex items-center gap-2 text-headline-md font-headline-md font-bold text-primary">
                    <span class="material-symbols-outlined text-secondary-container">local_fire_department</span>{{ __('browse.home.featured') }}
                </h2>
            </div>
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featured as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Upcoming --}}
    <section class="flex flex-col gap-space-md">
        <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.home.upcoming') }}</h2>
        @if ($upcoming->isNotEmpty())
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($upcoming as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        @else
            <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">event_busy</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('browse.home.empty', ['country' => $country?->name ?? '—']) }}</p>
            </div>
        @endif
    </section>

    {{-- Trust strip --}}
    <section class="flex flex-col gap-space-md">
        <div class="flex flex-col">
            <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.home.trust_title') }}</h2>
            <p class="mt-1 text-body-md font-body-md text-on-surface-variant">{{ __('browse.home.trust_subtitle') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
            @php($trust = [['verified', 'trust1'], ['lock_reset', 'trust2'], ['support_agent', 'trust3']])
            @foreach ($trust as [$icon, $k])
                <div class="flex items-start gap-space-sm rounded-xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-tertiary-fixed-dim/40 text-on-tertiary-container">
                        <span class="material-symbols-outlined text-[26px]">{{ $icon }}</span>
                    </div>
                    <div class="flex flex-col">
                        <h3 class="mb-1 text-title-md font-title-md font-bold text-on-surface">{{ __("browse.home.{$k}_t") }}</h3>
                        <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __("browse.home.{$k}_d") }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>

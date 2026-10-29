@props(['event'])

@php
    $locale = app()->getLocale();
    $e = $event;
    $poster = $e->posterUrl();
    $priceFrom = $e->priceFrom();
    $offers = $e->offers_count ?? null;
    $catIcons = ['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'];
    $icon = $catIcons[$e->category?->slug] ?? 'confirmation_number';
@endphp

<div class="flex flex-col overflow-hidden rounded-2xl border border-surface-variant/40 bg-surface-container-lowest shadow-sm transition-shadow hover:shadow-md sm:flex-row">
    {{-- Poster --}}
    <div class="relative h-40 w-full shrink-0 overflow-hidden bg-primary-container sm:h-auto sm:w-56">
        @if ($poster)
            <img src="{{ $poster }}" alt="{{ $e->matchTitle }}" loading="lazy" class="h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-transparent to-transparent sm:bg-gradient-to-r sm:from-transparent sm:to-primary/10"></div>
        <span class="absolute top-2 start-2 inline-flex items-center gap-1 rounded-full bg-surface/90 px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-on-surface">
            <span class="material-symbols-outlined text-[14px]">calendar_month</span>{{ $e->starts_at?->locale($locale)->isoFormat('D MMM') }}
        </span>
        <span class="absolute bottom-2 start-2 inline-flex items-center gap-1 rounded-full bg-primary-container/90 px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-on-primary">
            <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>{{ $e->category?->name }}
        </span>
    </div>

    {{-- Content --}}
    <div class="flex flex-1 flex-col gap-space-sm p-space-md">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-full bg-tertiary-container/60 px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-tertiary-fixed">
                <span class="material-symbols-outlined text-[14px]" style="font-variation-settings:'FILL' 1;">verified</span>{{ __('browse.verified') }}
            </span>
            @if ($e->is_featured)
                <span class="inline-flex items-center gap-1 rounded-full bg-secondary-container px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-secondary">
                    <span class="material-symbols-outlined text-[14px]">bolt</span>{{ __('event.tag_high_demand') }}
                </span>
            @endif
        </div>

        <h3 class="text-title-md font-title-md font-bold text-on-surface sm:text-headline-sm sm:font-headline-sm">{{ $e->matchTitle }}</h3>

        <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 text-label-md font-label-md text-on-surface-variant">
            <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">location_on</span>{{ $e->venue?->name }} · {{ $e->venue?->city?->name }}</span>
            <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">schedule</span>{{ $e->starts_at?->locale($locale)->isoFormat('ddd D MMM • h:mm A') }}</span>
        </div>

        <div class="mt-auto flex flex-wrap items-center gap-x-space-md gap-y-1 text-label-sm font-label-sm text-on-surface-variant">
            @if ($offers !== null && $offers > 0)
                <span class="flex items-center gap-1 text-tertiary-fixed-dim">
                    <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' 1;">local_activity</span>{{ __('browse.search.offers', ['count' => $offers]) }}
                </span>
            @endif
            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('event.delivery_instant') }}</span>
        </div>
    </div>

    {{-- Price panel --}}
    <div class="flex shrink-0 flex-col items-stretch justify-center gap-space-sm border-t border-surface-variant/40 bg-surface-container-low/60 p-space-md sm:w-48 sm:border-s sm:border-t-0">
        <div class="text-center">
            <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.from') }}</p>
            <p class="text-headline-sm font-headline-sm font-bold text-primary-container">{{ $priceFrom?->format($locale) ?? __('browse.price_tba') }}</p>
        </div>
        <a href="{{ route('events.show', $e->slug) }}" wire:navigate
           class="flex h-11 items-center justify-center gap-1.5 rounded-xl bg-secondary-container text-label-md font-label-md font-bold text-on-secondary transition-colors hover:bg-secondary">
            {{ __('browse.home.local_book') }}<span class="material-symbols-outlined text-[18px]">{{ $locale === 'ar' ? 'arrow_back' : 'arrow_forward' }}</span>
        </a>
    </div>
</div>

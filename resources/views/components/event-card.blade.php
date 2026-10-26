@props(['event'])

@php
    $locale = app()->getLocale();
    $icons = ['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'];
    $icon = $icons[$event->category?->slug] ?? 'confirmation_number';
    $poster = $event->poster_path ? \Illuminate\Support\Facades\Storage::url($event->poster_path) : null;
    $from = $event->priceFrom();
    $past = $event->isPast();
@endphp

<div class="group flex flex-col justify-between overflow-hidden rounded-xl border border-surface-variant/40 bg-surface-container-lowest shadow-sm transition-all hover:shadow-md">
    <div>
        <div class="relative aspect-[16/10] w-full overflow-hidden bg-surface-container">
            @if ($poster)
                <img src="{{ $poster }}" alt="{{ $event->title }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105 {{ $past ? 'grayscale' : '' }}">
            @else
                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-primary-container to-primary {{ $past ? 'grayscale' : '' }}">
                    <span class="material-symbols-outlined text-[48px] text-secondary-container/80">{{ $icon }}</span>
                </div>
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-transparent to-transparent"></div>

            <div class="absolute top-2.5 {{ $locale === 'ar' ? 'right-2.5' : 'left-2.5' }} rounded-lg bg-surface-container-lowest/95 px-2.5 py-1 shadow-sm backdrop-blur-md">
                <span class="text-label-sm font-label-sm font-bold text-primary">{{ $event->starts_at?->locale($locale)->isoFormat('ddd D MMM') }}</span>
            </div>

            @unless ($past)
                <div class="absolute top-2.5 {{ $locale === 'ar' ? 'left-2.5' : 'right-2.5' }} flex items-center gap-1 rounded bg-tertiary-container/85 px-2 py-0.5 text-label-sm font-label-sm font-bold text-on-tertiary-container backdrop-blur-md">
                    <span class="material-symbols-outlined text-[12px]">verified</span><span>{{ __('browse.verified') }}</span>
                </div>
            @else
                <div class="absolute top-2.5 {{ $locale === 'ar' ? 'left-2.5' : 'right-2.5' }} rounded bg-inverse-surface/80 px-2 py-0.5 text-label-sm font-label-sm font-bold text-inverse-on-surface">{{ __('browse.past') }}</div>
            @endunless

            @if ($event->venue)
                <div class="absolute bottom-2.5 {{ $locale === 'ar' ? 'right-2.5' : 'left-2.5' }} flex items-center gap-1 text-on-primary">
                    <span class="material-symbols-outlined text-[14px]">stadium</span>
                    <span class="text-label-sm font-label-sm opacity-90">{{ $event->venue->name }} · {{ $event->venue->city?->name }}</span>
                </div>
            @endif
        </div>

        <div class="p-space-md">
            <div class="mb-1 flex items-center gap-1.5 text-label-sm font-label-sm font-semibold text-secondary-container">
                <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>
                <span>{{ $event->category?->name }}</span>
            </div>
            <h3 class="mb-2 line-clamp-1 text-title-md font-title-md font-bold text-on-surface">{{ $event->matchTitle }}</h3>
        </div>
    </div>

    <div class="flex items-center justify-between border-t border-dashed border-surface-variant/60 px-space-md pb-space-md pt-2">
        <div class="flex flex-col">
            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.from') }}</span>
            @if ($from)
                <span class="text-headline-sm font-headline-sm font-bold text-primary">{{ $from->format($locale) }}</span>
            @else
                <span class="text-body-md font-body-md font-semibold text-on-surface-variant">{{ __('browse.price_tba') }}</span>
            @endif
        </div>
        <a href="{{ route('events.show', $event->slug) }}" wire:navigate class="rounded-lg bg-primary-container px-3.5 py-2 text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-primary">{{ __('browse.book') }}</a>
    </div>
</div>

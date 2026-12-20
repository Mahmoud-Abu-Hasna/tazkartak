@props(['event', 'past' => false, 'eager' => false])

@php
    use Illuminate\Support\Str;
    $locale = app()->getLocale();
    $e = $event;
    $poster = $e->posterUrl();
    $crestA = Str::of($e->team_a_en)->after('Al ')->substr(0, 3)->upper();
    $crestB = Str::of($e->team_b_en)->after('Al ')->substr(0, 3)->upper();
    $priceFrom = $e->priceFrom();
@endphp

<div class="flex flex-col overflow-hidden rounded-2xl border border-surface-variant/40 bg-surface-container-lowest shadow-sm transition-shadow hover:shadow-md">
    {{-- Poster + overlay --}}
    <div class="relative h-36 w-full overflow-hidden bg-primary-container">
        @if ($poster)
            <x-responsive-poster :event="$e" :eager="$eager" :alt="$e->matchTitle" sizes="(max-width:640px) 90vw, (max-width:1024px) 45vw, 360px" class="h-full w-full object-cover" />
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-primary/90 via-primary/30 to-transparent"></div>
        <span class="absolute top-2 start-2 inline-flex items-center gap-1 rounded-full bg-surface/90 px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-on-surface">
            <span class="material-symbols-outlined text-[14px]">stadium</span>{{ $e->venue?->city?->name }}
        </span>
        @if ($past)
            <span class="absolute top-2 end-2 inline-flex items-center gap-1 rounded-full bg-inverse-surface/90 px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-inverse-on-surface">
                {{ __('browse.category.ended') }}
            </span>
        @elseif ($e->is_derby)
            <span class="absolute top-2 end-2 inline-flex items-center gap-1 rounded-full bg-secondary-fixed px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-secondary-fixed-variant">
                <span class="material-symbols-outlined text-[14px]">local_fire_department</span>{{ __('browse.category.chip_derby') }}
            </span>
        @endif
    </div>

    {{-- Versus panel --}}
    <div class="flex items-center justify-between gap-space-xs bg-primary-container px-space-md py-space-sm text-on-primary">
        <div class="flex flex-1 items-center justify-end gap-2">
            <span class="text-title-md font-title-md font-bold">{{ $e->localized('team_a') }}</span>
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-on-primary/15 text-label-sm font-label-sm font-bold">{{ $crestA }}</span>
        </div>
        @if ($past && $e->hasResult())
            <div class="flex items-center gap-1 rounded-lg bg-on-primary/15 px-2.5 py-1 text-headline-sm font-headline-sm font-bold">
                <span>{{ $e->result_a }}</span><span class="text-secondary-fixed">-</span><span>{{ $e->result_b }}</span>
            </div>
        @else
            <span class="rounded-lg bg-on-primary/10 px-2 py-1 text-label-sm font-label-sm font-semibold text-surface-variant">{{ __('browse.home.vs') }}</span>
        @endif
        <div class="flex flex-1 items-center justify-start gap-2">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-on-primary/15 text-label-sm font-label-sm font-bold">{{ $crestB }}</span>
            <span class="text-title-md font-title-md font-bold">{{ $e->localized('team_b') }}</span>
        </div>
    </div>

    {{-- Body --}}
    <div class="flex flex-1 flex-col gap-space-sm p-space-md">
        <div class="flex flex-col gap-1 text-label-md font-label-md text-on-surface-variant">
            <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">calendar_month</span>{{ $e->starts_at?->locale($locale)->isoFormat('ddd D MMM YYYY • h:mm A') }}</span>
            <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">location_on</span>{{ $e->venue?->name }}</span>
        </div>

        @if ($past)
            <a href="{{ route('events.show', $e->slug) }}" wire:navigate
               class="mt-auto flex h-10 items-center justify-center gap-1.5 rounded-xl bg-surface-container-high text-label-md font-label-md font-bold text-on-surface transition-colors hover:bg-surface-container-highest">
                <span class="material-symbols-outlined text-[18px]">scoreboard</span>{{ __('browse.category.match_summary') }}
            </a>
        @else
            <div class="mt-auto flex items-center justify-between gap-space-sm border-t border-surface-variant/40 pt-space-sm">
                <div class="flex flex-col">
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.from') }}</span>
                    <span class="text-title-md font-title-md font-bold text-primary-container">{{ $priceFrom?->format($locale) ?? __('browse.price_tba') }}</span>
                </div>
                <a href="{{ route('events.show', $e->slug) }}" wire:navigate
                   class="flex h-10 items-center justify-center gap-1.5 rounded-xl bg-orange-brand-cta px-space-md text-[19px] leading-6 font-label-md font-bold text-on-secondary transition-colors hover:bg-secondary">
                    {{ __('browse.home.local_book') }}<span class="material-symbols-outlined text-[18px]">{{ $locale === 'ar' ? 'arrow_back' : 'arrow_forward' }}</span>
                </a>
            </div>
        @endif
    </div>
</div>

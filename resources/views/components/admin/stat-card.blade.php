@props([
    'icon' => 'insights',
    'label' => '',
    'value' => '',
    'accent' => 'bg-primary-container/10 text-primary-container',
    'delta' => null,
    'deltaDir' => 'up',
    'href' => null,
])

@php
    $isUp = $deltaDir !== 'down';
    $deltaClasses = $isUp
        ? 'bg-tertiary-fixed/30 text-on-tertiary-fixed-variant'
        : 'bg-error-container/50 text-on-error-container';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->class([
        'block rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-sm',
        'transition-shadow hover:shadow-md focus-visible:outline-2 focus-visible:outline-primary-container' => $href,
    ]) }}
>
    <div class="flex items-start justify-between gap-space-sm">
        <div class="min-w-0">
            <p class="text-label-md font-label-md text-on-surface-variant">{{ $label }}</p>
            <p class="mt-space-xs truncate text-headline-lg font-headline-lg font-bold text-on-surface">{{ $value }}</p>
        </div>
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $accent }}">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $icon }}</span>
        </span>
    </div>

    @if ($delta)
        <div class="mt-space-sm">
            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold {{ $deltaClasses }}">
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ $isUp ? 'trending_up' : 'trending_down' }}</span>
                <span dir="ltr">{{ $delta }}</span>
            </span>
        </div>
    @endif

    @isset($chart)
        @if (! $chart->isEmpty())
            <div class="mt-space-sm">{{ $chart }}</div>
        @endif
    @endisset
</{{ $tag }}>

@props([
    'tone' => 'neutral',
    'icon' => null,
])

@php
    $tones = [
        'success' => 'bg-tertiary-fixed/30 text-on-tertiary-fixed-variant',
        'warn' => 'bg-secondary-fixed text-on-secondary-fixed',
        'error' => 'bg-error-container text-on-error-container',
        'info' => 'bg-primary-container/10 text-primary-container',
        'neutral' => 'bg-surface-container text-on-surface-variant',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold '.($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($icon)
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ $icon }}</span>
    @endif
    {{ $slot }}
</span>

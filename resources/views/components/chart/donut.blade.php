@props([
    'segments' => null,
    'percent' => null,
    'size' => 'h-32 w-32',
    'thickness' => 4,
])

@php
    $tones = [
        'primary-container' => 'text-primary-container',
        'secondary-container' => 'text-secondary-container',
        'tertiary' => 'text-on-tertiary-container',
        'emerald' => 'text-on-tertiary-container',
        'error' => 'text-error',
        'neutral' => 'text-outline-variant',
    ];
    // Circumference normalised to 100 (r = 100 / 2π) so values map directly to percentages.
    $r = 15.9155;
    $segs = [];
    if (is_array($segments) && count($segments)) {
        $total = array_sum(array_map(fn ($s) => max(0, (float) ($s['value'] ?? 0)), $segments));
        $cum = 0;
        if ($total > 0) {
            foreach ($segments as $s) {
                $pct = max(0, (float) ($s['value'] ?? 0)) / $total * 100;
                if ($pct <= 0) {
                    continue;
                }
                $segs[] = [
                    'pct' => round($pct, 3),
                    'offset' => round(25 - $cum, 3),
                    'class' => $tones[$s['tone'] ?? 'primary-container'] ?? $tones['primary-container'],
                ];
                $cum += $pct;
            }
        }
    } elseif ($percent !== null) {
        $pct = min(100, max(0, (float) $percent));
        if ($pct > 0) {
            $segs[] = ['pct' => $pct, 'offset' => 25, 'class' => $tones['primary-container']];
        }
    }
@endphp

<div {{ $attributes->merge(['class' => "relative inline-flex shrink-0 items-center justify-center {$size}"]) }}>
    <svg viewBox="0 0 36 36" role="img" aria-hidden="true" class="absolute inset-0 h-full w-full">
        <circle cx="18" cy="18" r="{{ $r }}" fill="none" stroke="currentColor" stroke-width="{{ $thickness }}" class="text-surface-variant"/>
        @foreach ($segs as $s)
            <circle cx="18" cy="18" r="{{ $r }}" fill="none" stroke="currentColor" stroke-width="{{ $thickness }}"
                    stroke-dasharray="{{ $s['pct'] }} {{ round(100 - $s['pct'], 3) }}" stroke-dashoffset="{{ $s['offset'] }}"
                    class="{{ $s['class'] }}"/>
        @endforeach
    </svg>
    <div class="relative text-center">{{ $slot }}</div>
</div>

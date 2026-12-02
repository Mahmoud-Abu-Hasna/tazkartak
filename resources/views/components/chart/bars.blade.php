@props([
    'values' => [],
    'labels' => [],
    'tone' => 'primary-container',
    'height' => 'h-24',
])

@php
    $tones = [
        'primary-container' => 'text-primary-container',
        'secondary-container' => 'text-secondary-container',
        'tertiary' => 'text-on-tertiary-container',
        'emerald' => 'text-on-tertiary-container',
        'error' => 'text-error',
    ];
    $color = $tones[$tone] ?? $tones['primary-container'];
    $vals = array_values(array_map(fn ($v) => max(0, (float) $v), (array) $values));
    $labels = array_values((array) $labels);
    $n = count($vals);
    $max = $n ? max($vals) : 0;
    $gap = 2;
    $w = $n ? (100 - $gap * ($n - 1)) / $n : 0;
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    <svg viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-hidden="true" class="block w-full {{ $height }} {{ $color }}">
        <line x1="0" y1="99.5" x2="100" y2="99.5" stroke="currentColor" stroke-opacity="0.15" stroke-width="1" vector-effect="non-scaling-stroke"/>
        @foreach ($vals as $i => $v)
            @php
                $h = $max > 0 ? max($v / $max * 96, $v > 0 ? 2 : 0) : 0;
                $x = $i * ($w + $gap);
            @endphp
            @if ($h > 0)
                <rect x="{{ round($x, 3) }}" y="{{ round(100 - $h, 3) }}" width="{{ round($w, 3) }}" height="{{ round($h, 3) }}" rx="1.5" fill="currentColor" fill-opacity="{{ $i === $n - 1 ? '1' : '0.55' }}"/>
            @else
                <rect x="{{ round($x, 3) }}" y="98" width="{{ round($w, 3) }}" height="2" fill="currentColor" fill-opacity="0.2"/>
            @endif
        @endforeach
    </svg>

    @if (count($labels))
        <div class="mt-1 flex justify-between gap-1 text-label-sm font-label-sm text-on-surface-variant" aria-hidden="true">
            @foreach ($labels as $label)
                <span class="min-w-0 flex-1 truncate text-center">{{ $label }}</span>
            @endforeach
        </div>
    @endif
</div>

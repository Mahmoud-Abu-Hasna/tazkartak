@props([
    'points' => [],
    'tone' => 'primary-container',
    'height' => 'h-10',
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
    $vals = array_values(array_map('floatval', (array) $points));
    $n = count($vals);
    $line = '';
    $area = '';
    if ($n >= 1) {
        $min = min($vals);
        $max = max($vals);
        $range = $max - $min;
        $coords = [];
        foreach ($vals as $i => $v) {
            $x = $n === 1 ? 0 : ($i / ($n - 1)) * 100;
            // Vertical padding keeps the stroke inside the box; a flat series sits mid-height.
            $y = $range > 0 ? 92 - (($v - $min) / $range) * 84 : 50;
            $coords[] = [round($x, 2), round($y, 2)];
        }
        if ($n === 1) {
            $coords[] = [100, $coords[0][1]];
        }
        $line = 'M'.implode(' L', array_map(fn ($c) => $c[0].' '.$c[1], $coords));
        $last = end($coords);
        $area = $line.' L'.$last[0].' 100 L'.$coords[0][0].' 100 Z';
    }
@endphp

<svg viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-hidden="true"
     {{ $attributes->merge(['class' => "block w-full {$height} {$color}"]) }}>
    @if ($n === 0)
        <line x1="0" y1="50" x2="100" y2="50" stroke="currentColor" stroke-opacity="0.2" stroke-width="2" stroke-dasharray="4 4" vector-effect="non-scaling-stroke"/>
    @else
        <path d="{{ $area }}" fill="currentColor" fill-opacity="0.12" stroke="none"/>
        <path d="{{ $line }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
    @endif
</svg>

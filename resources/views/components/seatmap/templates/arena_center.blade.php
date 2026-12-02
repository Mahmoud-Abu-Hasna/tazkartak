{{-- arena_center: centre ring (boxing/wrestling), 10 slots. Fragment only; parent provides <svg viewBox="0 0 400 300">. --}}
<rect x="4" y="4" width="392" height="292" rx="60" fill="#241442" fill-opacity="0.55"></rect>
<rect x="130" y="76" width="140" height="148" rx="14" fill="#3b2a63" fill-opacity="0.9" pointer-events="none"></rect>

@include('components.seatmap.templates._slots', [
    'sectors' => $sectors,
    'selected' => $selected ?? null,
    'slots' => [
        'NU' => ['rect' => [100, 12, 200, 32]],
        'NL' => ['rect' => [130, 48, 140, 24]],
        'VIP' => ['rect' => [140, 80, 120, 30]],
        'WU' => ['rect' => [6, 70, 48, 160]],
        'WL' => ['rect' => [62, 84, 60, 132]],
        'EL' => ['rect' => [278, 84, 60, 132]],
        'EU' => ['rect' => [346, 70, 48, 160]],
        'SL' => ['rect' => [130, 228, 140, 24]],
        'SU' => ['rect' => [100, 256, 200, 32]],
        'RING' => ['d' => 'M152,118 H248 Q260,118 260,130 V170 Q260,182 248,182 H152 Q140,182 140,170 V130 Q140,118 152,118 Z M170,134 V166 H230 V134 Z', 'lx' => 200, 'ly' => 126, 'fs' => 9],
    ],
])

{{-- central graphic: ring canvas + ropes (drawn above the RING sector's hole; non-interactive) --}}
<g data-graphic="ring" pointer-events="none">
    <rect x="170" y="134" width="60" height="32" fill="#f3eaff"></rect>
    <rect x="172" y="136" width="56" height="28" fill="none" stroke="#DC2626" stroke-width="1.6"></rect>
    <rect x="176" y="140" width="48" height="20" fill="none" stroke="#ffffff" stroke-width="1"></rect>
    <g fill="#241442">
        <circle cx="172" cy="136" r="2.2"></circle><circle cx="228" cy="136" r="2.2"></circle>
        <circle cx="172" cy="164" r="2.2"></circle><circle cx="228" cy="164" r="2.2"></circle>
    </g>
</g>

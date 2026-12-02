{{-- tennis_court: court + net, 7 slots. Fragment only; parent provides <svg viewBox="0 0 400 300">. --}}
<rect x="4" y="4" width="392" height="292" rx="40" fill="#241442" fill-opacity="0.55"></rect>

{{-- central graphic: court --}}
<g data-graphic="court" pointer-events="none">
    <rect x="100" y="112" width="200" height="76" rx="3" fill="#1e4e8c"></rect>
    <rect x="116" y="120" width="168" height="60" fill="#2b6cb0"></rect>
    <g fill="none" stroke="#ffffff" stroke-opacity="0.9" stroke-width="1.3">
        <rect x="116" y="120" width="168" height="60"></rect>
        <line x1="116" y1="129" x2="284" y2="129"></line>
        <line x1="116" y1="171" x2="284" y2="171"></line>
        <line x1="154" y1="129" x2="154" y2="171"></line>
        <line x1="246" y1="129" x2="246" y2="171"></line>
        <line x1="154" y1="150" x2="246" y2="150"></line>
    </g>
    <line x1="200" y1="114" x2="200" y2="186" stroke="#f3eaff" stroke-width="2.4" stroke-dasharray="2 1.6"></line>
</g>

@include('components.seatmap.templates._slots', [
    'sectors' => $sectors,
    'selected' => $selected ?? null,
    'slots' => [
        'UN' => ['rect' => [70, 10, 260, 32]],
        'VIP' => ['rect' => [150, 48, 100, 28]],
        'CSN' => ['rect' => [110, 82, 180, 24]],
        'CSS' => ['rect' => [110, 194, 180, 24]],
        'LW' => ['rect' => [30, 90, 56, 120]],
        'LE' => ['rect' => [314, 90, 56, 120]],
        'US' => ['rect' => [70, 256, 260, 32]],
    ],
])

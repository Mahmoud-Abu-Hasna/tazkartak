{{-- athletics_track: oval track + infield, 8 slots. Fragment only; parent provides <svg viewBox="0 0 400 300">. --}}
<rect x="4" y="4" width="392" height="292" rx="40" fill="#241442" fill-opacity="0.55"></rect>

{{-- central graphic: track oval --}}
<g data-graphic="track" pointer-events="none">
    <rect x="66" y="48" width="268" height="184" rx="92" fill="#c2410c"></rect>
    <rect x="76" y="58" width="248" height="164" rx="82" fill="none" stroke="#ffffff" stroke-opacity="0.55" stroke-width="1"></rect>
    <rect x="86" y="68" width="228" height="144" rx="72" fill="none" stroke="#ffffff" stroke-opacity="0.55" stroke-width="1"></rect>
    <rect x="96" y="78" width="208" height="124" rx="62" fill="#15803d"></rect>
    <line x1="302" y1="104" x2="302" y2="176" stroke="#ffffff" stroke-opacity="0.8" stroke-width="1.4"></line>
</g>

@include('components.seatmap.templates._slots', [
    'sectors' => $sectors,
    'selected' => $selected ?? null,
    'slots' => [
        'BSL' => ['rect' => [56, 8, 140, 32]],
        'BSU' => ['rect' => [204, 8, 140, 32]],
        'VIP' => ['rect' => [150, 242, 100, 24]],
        'MSL' => ['rect' => [56, 270, 140, 24]],
        'MSU' => ['rect' => [204, 270, 140, 24]],
        'CW' => ['rect' => [6, 100, 52, 100]],
        'CE' => ['rect' => [342, 100, 52, 100]],
        'INF' => ['rect' => [146, 122, 108, 56]],
    ],
])

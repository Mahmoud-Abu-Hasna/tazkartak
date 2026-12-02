{{-- football_stadium: pitch, 11 slots. Fragment only; parent provides <svg viewBox="0 0 400 300">. --}}
<rect x="4" y="4" width="392" height="292" rx="46" fill="#241442" fill-opacity="0.55"></rect>

{{-- central graphic: pitch --}}
<g data-graphic="pitch" pointer-events="none">
    <rect x="80" y="70" width="240" height="160" rx="4" fill="#15803d"></rect>
    @foreach ([0, 2, 4, 6] as $i)
        <rect x="{{ 80 + $i * 30 }}" y="70" width="30" height="160" fill="#16a34a" fill-opacity="0.55"></rect>
    @endforeach
    <g fill="none" stroke="#ffffff" stroke-opacity="0.85" stroke-width="1.4">
        <rect x="86" y="76" width="228" height="148"></rect>
        <line x1="200" y1="76" x2="200" y2="224"></line>
        <circle cx="200" cy="150" r="22"></circle>
        <rect x="86" y="118" width="30" height="64"></rect>
        <rect x="284" y="118" width="30" height="64"></rect>
        <rect x="86" y="134" width="12" height="32"></rect>
        <rect x="302" y="134" width="12" height="32"></rect>
    </g>
    <circle cx="200" cy="150" r="2.4" fill="#ffffff" fill-opacity="0.9"></circle>
</g>

@include('components.seatmap.templates._slots', [
    'sectors' => $sectors,
    'selected' => $selected ?? null,
    'slots' => [
        'VIPE' => ['rect' => [164, 14, 72, 48]],
        'NL' => ['d' => 'M56,62 V28 Q56,14 70,14 H158 V62 Z', 'lx' => 108, 'ly' => 38],
        'NU' => ['d' => 'M242,62 V14 H330 Q344,14 344,28 V62 Z', 'lx' => 293, 'ly' => 38],
        'VIPW' => ['rect' => [164, 238, 72, 48]],
        'SL' => ['d' => 'M56,238 H158 V286 H70 Q56,286 56,272 Z', 'lx' => 108, 'ly' => 262],
        'SU' => ['d' => 'M242,238 H344 V272 Q344,286 330,286 H242 Z', 'lx' => 293, 'ly' => 262],
        'WL' => ['rect' => [12, 80, 60, 54]],
        'GA' => ['rect' => [12, 138, 60, 24]],
        'WU' => ['rect' => [12, 166, 60, 54]],
        'EL' => ['rect' => [328, 80, 60, 54]],
        'EU' => ['rect' => [328, 166, 60, 54]],
    ],
])

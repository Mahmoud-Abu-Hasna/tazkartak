{{-- concert_stage: stage at the top, 10 slots. Fragment only; parent provides <svg viewBox="0 0 400 300">. --}}
<rect x="4" y="4" width="392" height="292" rx="30" fill="#241442" fill-opacity="0.55"></rect>

{{-- central graphic: stage band + thrust --}}
<g data-graphic="stage" pointer-events="none">
    <path d="M96,56 L112,10 H288 L304,56 Z" fill="#3b2a63" stroke="#cbc4cf" stroke-width="1.5" stroke-linejoin="round"></path>
    <path d="M168,56 H232 V66 H168 Z" fill="#3b2a63" stroke="#cbc4cf" stroke-width="1.5"></path>
    <path d="M128,22 H272" stroke="#FF6B00" stroke-opacity="0.8" stroke-width="2" stroke-linecap="round"></path>
    <text x="200" y="42" text-anchor="middle" fill="#f3eaff" font-size="10" font-weight="700" letter-spacing="1.5">{{ __('seatmap.graphics.stage') }}</text>
</g>

@include('components.seatmap.templates._slots', [
    'sectors' => $sectors,
    'selected' => $selected ?? null,
    'slots' => [
        'VIP' => ['rect' => [124, 72, 152, 36]],
        'PIT' => ['rect' => [160, 116, 80, 46]],
        'FL' => ['rect' => [86, 116, 68, 68]],
        'FC' => ['rect' => [160, 168, 80, 44]],
        'FR' => ['rect' => [246, 116, 68, 68]],
        'SL' => ['rect' => [16, 86, 64, 128]],
        'SR' => ['rect' => [320, 86, 64, 128]],
        'UL' => ['rect' => [56, 232, 92, 46]],
        'UC' => ['rect' => [154, 232, 92, 46]],
        'UR' => ['rect' => [252, 232, 92, 46]],
    ],
])

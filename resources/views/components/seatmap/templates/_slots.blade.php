{{-- Shared slot renderer for seat-map templates.
     $slots   : code => ['rect'=>[x,y,w,h]] | ['d'=>path, 'lx'=>x, 'ly'=>y]
     $sectors : event sectors keyed by code (fill comes from event_sectors.color)
     $selected: currently selected sector code or null
     The FIRST shape inside each [data-sector] group is the one the Alpine restyle() strokes. --}}
@foreach ($slots as $code => $slot)
    @php
        $on = ($selected ?? null) === $code;
        $sector = $sectors[$code] ?? null;
        $lx = $slot['lx'] ?? ($slot['rect'][0] + $slot['rect'][2] / 2);
        $ly = $slot['ly'] ?? ($slot['rect'][1] + $slot['rect'][3] / 2);
        $fs = $slot['fs'] ?? 11;
    @endphp
    <g data-sector="{{ $code }}" class="cursor-pointer" role="button" aria-pressed="{{ $on ? 'true' : 'false' }}"
       aria-label="{{ $code }}{{ $sector?->name ? ' — '.$sector->name : '' }}"
       style="opacity: {{ ($selected ?? null) && ! $on ? '0.4' : '1' }}">
        @if (isset($slot['rect']))
            <rect x="{{ $slot['rect'][0] }}" y="{{ $slot['rect'][1] }}" width="{{ $slot['rect'][2] }}" height="{{ $slot['rect'][3] }}" rx="6"
                  fill="{{ $sector?->color ?? '#9ca3af' }}" stroke="{{ $on ? '#FF6B00' : '#ffffff' }}" stroke-width="{{ $on ? 4 : 1.5 }}"></rect>
        @else
            <path d="{{ $slot['d'] }}" fill="{{ $sector?->color ?? '#9ca3af' }}" stroke="{{ $on ? '#FF6B00' : '#ffffff' }}"
                  stroke-width="{{ $on ? 4 : 1.5 }}" stroke-linejoin="round" fill-rule="evenodd"></path>
        @endif
        <text x="{{ $lx }}" y="{{ $ly + $fs * 0.36 }}" text-anchor="middle" fill="#ffffff" font-size="{{ $fs }}" font-weight="700"
              stroke="#241442" stroke-opacity="0.55" stroke-width="2.2" paint-order="stroke" pointer-events="none">{{ $code }}</text>
    </g>
@endforeach

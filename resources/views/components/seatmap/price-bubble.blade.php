{{-- Grintahub-style price tags, drawn at each template slot's registry anchor.
     Receives: $key (template key), $sectors (keyed by code), $locale, optional $selected.
     Non-interactive (pointer-events none) so clicks fall through to the sector group underneath.
     Unpriced sectors emit no bubble (the code label in the shape remains). --}}
@php
    $tpl = \App\Support\SeatMap\TemplateRegistry::get($key);
@endphp
@if ($tpl)
    <g data-price-bubbles pointer-events="none">
        @foreach ($tpl->slots as $slot)
            @php
                $code = $slot['code'];
                $sector = $sectors[$code] ?? null;
                $money = $sector?->basePrice();
                $price = $money ? $money->format($locale ?? app()->getLocale()) : null;
            @endphp
            @continue(! $sector || ! $price)
            @php
                [$ax, $ay] = $slot['anchor'];
                $w = min(66, max(40, mb_strlen($price) * 5.2 + 10));
                $on = ($selected ?? null) === $code;
                $dim = ($selected ?? null) && ! $on;
            @endphp
            <g data-price-bubble="{{ $code }}" style="opacity: {{ $dim ? '0.4' : '1' }}"
               role="img" aria-label="{{ __('seatmap.bubble_aria', ['code' => $code, 'price' => $price]) }}">
                <rect x="{{ $ax - $w / 2 }}" y="{{ $ay - 11 }}" width="{{ $w }}" height="22" rx="7"
                      fill="#ffffff" stroke="{{ $on ? '#FF6B00' : '#241442' }}" stroke-opacity="{{ $on ? 1 : 0.25 }}" stroke-width="{{ $on ? 1.6 : 0.8 }}"></rect>
                <text x="{{ $ax }}" y="{{ $ay - 1 }}" text-anchor="middle" fill="#B84A00" font-size="7.5" font-weight="800">{{ $code }}</text>
                <text x="{{ $ax }}" y="{{ $ay + 7.5 }}" text-anchor="middle" fill="#241442" font-size="7.5" font-weight="700">{{ $price }}</text>
            </g>
        @endforeach
    </g>
@endif

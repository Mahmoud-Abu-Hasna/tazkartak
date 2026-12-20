@props([
    'event',
    'eager' => false,
    'alt' => '',
    'sizes' => '(max-width:640px) 90vw, (max-width:1024px) 45vw, 360px',
])

@php
    $data = $event->posterResponsive();
    $webp = $data['webp'] ?? [];
    $jpg = $data['jpg'] ?? [];
    $hasVariants = ! empty($webp) && ! empty($jpg);
    $lqip = $data['lqip'] ?? null;
    $srcset = fn (array $set) => collect($set)->map(fn ($url, $w) => "{$url} {$w}w")->implode(', ');
    $src = $hasVariants ? ($jpg[max(array_keys($jpg))] ?? $data['src']) : ($data['src'] ?? $event->posterUrl());
    $loadAttrs = $eager
        ? ['fetchpriority' => 'high', 'loading' => 'eager', 'decoding' => 'async']
        : ['loading' => 'lazy', 'decoding' => 'async'];
@endphp

@if ($data)
{{-- display:contents keeps the wrapper out of layout; the LQIP sits above the <img> and fades OUT (opacity only),
     so caller classes (transitions, scale, grayscale) on the <img> are never overridden. --}}
<span @if ($lqip) x-data="{ ready: false }" x-init="ready = ($refs.img.complete && $refs.img.naturalWidth > 0)" @endif class="contents">
    @if ($hasVariants)
        <picture>
            <source type="image/webp" srcset="{{ $srcset($webp) }}" sizes="{{ $sizes }}">
            <img x-ref="img"
                 @if ($lqip) x-on:load="ready = true" x-on:error="ready = true" @endif
                 src="{{ $src }}"
                 srcset="{{ $srcset($jpg) }}"
                 sizes="{{ $sizes }}"
                 alt="{{ $alt }}"
                 @if (! empty($data['width'])) width="{{ $data['width'] }}" @endif
                 @if (! empty($data['height'])) height="{{ $data['height'] }}" @endif
                 {{ $attributes->merge($loadAttrs) }}>
        </picture>
    @else
        <img x-ref="img"
             @if ($lqip) x-on:load="ready = true" x-on:error="ready = true" @endif
             src="{{ $src }}"
             alt="{{ $alt }}"
             @if (! empty($data['width'])) width="{{ $data['width'] }}" @endif
             @if (! empty($data['height'])) height="{{ $data['height'] }}" @endif
             {{ $attributes->merge($loadAttrs) }}>
    @endif

    @if ($lqip)
        <span aria-hidden="true"
              class="pointer-events-none absolute inset-0 overflow-hidden transition-opacity duration-500 ease-out motion-reduce:transition-none"
              x-bind:class="ready ? 'opacity-0' : 'opacity-100'">
            <span class="absolute inset-0 scale-110 bg-cover bg-center blur-xl" style="background-image:url('{{ $lqip }}')"></span>
        </span>
    @endif
</span>
@endif

@php
    $locale = app()->getLocale();
    $e = $event;
    $catIcons = ['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'];
    $icon = $catIcons[$e->category?->slug] ?? 'confirmation_number';
    $currency = $e->country?->currency_code;
    // Split sectors into two tiers around the pitch for the schematic map.
    $half = (int) ceil($sectors->count() / 2);
    $topTier = $sectors->take($half);
    $bottomTier = $sectors->slice($half);
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
            <span class="material-symbols-outlined text-[16px]">home</span>{{ __('layout.header.all_events') }}
        </a>
        <span class="material-symbols-outlined text-[14px] text-outline">{{ $locale === 'ar' ? 'chevron_left' : 'chevron_right' }}</span>
        @if ($e->category)
            <a href="{{ route('category', $e->category->slug) }}" wire:navigate class="transition-colors hover:text-primary">{{ $e->category->name }}</a>
            <span class="material-symbols-outlined text-[14px] text-outline">{{ $locale === 'ar' ? 'chevron_left' : 'chevron_right' }}</span>
        @endif
        <span class="font-bold text-primary">{{ $e->matchTitle }}</span>
    </nav>

    {{-- Banner --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-container to-primary p-space-lg text-on-primary shadow-xl sm:p-space-xl">
        <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-secondary-container/25 blur-3xl"></div>
        <div class="relative z-10 flex flex-col gap-space-sm">
            <div class="flex items-center gap-1.5 text-label-md font-label-md font-semibold text-secondary-fixed">
                <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
                <span>{{ $e->category?->name }}</span>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold leading-tight sm:text-headline-lg sm:font-headline-lg">{{ $e->matchTitle }}</h1>
            <div class="flex flex-wrap items-center gap-space-md text-body-md font-body-md text-surface-variant">
                <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">event</span>{{ $e->starts_at?->locale($locale)->isoFormat('dddd D MMMM YYYY • h:mm A') }}</span>
                @if ($e->venue)
                    <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">stadium</span>{{ $e->venue->name }} · {{ $e->venue->city?->name }}</span>
                @endif
            </div>
            <div class="pt-space-xs"><x-guarantee-badge size="lg" /></div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
        {{-- Map + filters --}}
        <div class="flex flex-col gap-space-lg lg:col-span-7">
            {{-- Interactive venue map (SVG, codes from event_sectors) --}}
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="mb-space-md flex items-center justify-between">
                    <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('event.map_title') }}</h2>
                    @if ($sector)
                        <button wire:click="selectSector(null)" class="flex items-center gap-1 text-label-md font-label-md font-semibold text-secondary-container hover:underline">
                            <span class="material-symbols-outlined text-[16px]">close</span>{{ __('event.clear_sector') }}
                        </button>
                    @endif
                </div>

                @if ($event->venue?->map_svg)
                    {{-- Option B: real per-venue floorplan (admin-authored SVG). Clicks + highlight
                         bind by data-sector; the codes still come from event_sectors (legend/filter/listings). --}}
                    <div class="cursor-pointer [&_svg]:w-full"
                         x-data="{ restyle() {
                             this.$root.querySelectorAll('[data-sector]').forEach(g => {
                                 const code = g.dataset.sector;
                                 g.style.opacity = ($wire.sector && $wire.sector !== code) ? '0.4' : '1';
                                 const shape = g.querySelector('rect,path,polygon');
                                 if (shape) {
                                     shape.setAttribute('stroke', $wire.sector === code ? '#241442' : '#ffffff');
                                     shape.setAttribute('stroke-width', $wire.sector === code ? '4' : '1.5');
                                 }
                             });
                         } }"
                         x-init="restyle()" x-effect="restyle()"
                         @click="const g = $event.target.closest('[data-sector]'); if (g) $wire.selectSector(g.dataset.sector)">
                        {!! $event->venue->map_svg !!}
                    </div>
                @else
                <svg viewBox="0 0 400 300" class="w-full select-none" role="group" aria-label="{{ __('event.map_title') }}">
                    {{-- pitch / stage --}}
                    <ellipse cx="200" cy="150" rx="58" ry="42" fill="#f3eaff" stroke="#cbc4cf" stroke-width="2"></ellipse>
                    <text x="200" y="155" text-anchor="middle" fill="#49454e" font-size="12" font-weight="600">{{ __('event.pitch') }}</text>

                    @if ($sectors->whereNotNull('shape')->isNotEmpty())
                        {{-- Real stadium-bowl geometry from event_sectors.shape --}}
                        @foreach ($sectors as $s)
                            @continue(! $s->shape)
                            <g wire:click="selectSector('{{ $s->code }}')" class="cursor-pointer" style="opacity: {{ $sector && $sector !== $s->code ? '0.4' : '1' }}">
                                <polygon points="{{ $s->shape['points'] }}" fill="{{ $s->color }}"
                                         stroke="{{ $sector === $s->code ? '#241442' : '#ffffff' }}" stroke-width="{{ $sector === $s->code ? 4 : 1.5 }}"></polygon>
                                <text x="{{ $s->shape['lx'] }}" y="{{ $s->shape['ly'] + 5 }}" text-anchor="middle" fill="#ffffff" font-size="15" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                    @else
                        {{-- Fallback schematic tiers for events without stored geometry --}}
                        @foreach ($topTier as $i => $s)
                            @php($w = 360 / max($topTier->count(), 1))
                            <g wire:click="selectSector('{{ $s->code }}')" class="cursor-pointer" style="opacity: {{ $sector && $sector !== $s->code ? '0.4' : '1' }}">
                                <rect x="{{ 23 + $i * $w }}" y="30" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $s->color }}" stroke="{{ $sector === $s->code ? '#241442' : 'transparent' }}" stroke-width="3"></rect>
                                <text x="{{ 20 + $i * $w + $w / 2 }}" y="65" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                        @foreach ($bottomTier as $i => $s)
                            @php($w = 360 / max($bottomTier->count(), 1))
                            <g wire:click="selectSector('{{ $s->code }}')" class="cursor-pointer" style="opacity: {{ $sector && $sector !== $s->code ? '0.4' : '1' }}">
                                <rect x="{{ 23 + $i * $w }}" y="210" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $s->color }}" stroke="{{ $sector === $s->code ? '#241442' : 'transparent' }}" stroke-width="3"></rect>
                                <text x="{{ 20 + $i * $w + $w / 2 }}" y="245" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                    @endif
                </svg>
                @endif

                {{-- Legend (same codes) --}}
                <div class="mt-space-md grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($sectors as $s)
                        <button wire:click="selectSector('{{ $s->code }}')"
                                class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-start transition-colors {{ $sector === $s->code ? 'bg-surface-container-high' : 'hover:bg-surface-container-low' }}">
                            <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $s->color }}"></span>
                            <span class="text-label-md font-label-md font-bold text-on-surface">{{ $s->code }}</span>
                            <span class="truncate text-label-sm font-label-sm text-on-surface-variant">{{ $s->name }}</span>
                            <span class="ms-auto text-label-sm font-label-sm text-outline">{{ $countsByCode[$s->code] ?? 0 }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Filter panel --}}
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="mb-space-md flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
                        <span class="material-symbols-outlined text-[22px]">tune</span>{{ __('event.filters') }}
                    </h2>
                    <button wire:click="resetFilters" class="text-label-md font-label-md font-semibold text-on-surface-variant hover:text-on-surface">{{ __('event.reset') }}</button>
                </div>
                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-sector">{{ __('event.sector') }}</label>
                        <select wire:model.live="sector" id="f-sector" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                            <option value="">{{ __('event.all_sectors') }}</option>
                            @foreach ($sectors as $s)
                                <option value="{{ $s->code }}">{{ $s->code }} — {{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-qty">{{ __('event.ticket_count') }}</label>
                        <input wire:model.live="minQty" id="f-qty" type="number" min="1" max="10" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-max">{{ __('event.max_price') }} ({{ $currency }})</label>
                        <input wire:model.live.debounce.400ms="maxPrice" id="f-max" type="number" min="0" placeholder="—" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                    <label class="flex cursor-pointer select-none items-center justify-between gap-space-sm self-end rounded-xl bg-surface-container-low px-3 py-2.5">
                        <span class="text-body-md font-body-md text-on-surface">{{ __('event.adjacent_only') }}</span>
                        <input wire:model.live="adjacentOnly" type="checkbox" class="h-5 w-5 rounded accent-secondary-container">
                    </label>
                </div>
            </div>
        </div>

        {{-- Listings --}}
        <div class="flex flex-col gap-space-md lg:col-span-5">
            <div class="flex items-center justify-between">
                <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('event.available_tickets') }}</h2>
                <span class="text-label-md font-label-md text-on-surface-variant">{{ __('browse.search.count', ['count' => $listings->count()]) }}</span>
            </div>

            @forelse ($listings as $listing)
                <div class="flex flex-col gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-md font-label-md font-bold text-white" style="background: {{ $sectorByCode[$listing->sector?->code]?->color ?? '#241442' }}">
                            {{ $listing->sector?->code }}
                        </span>
                        <span class="text-headline-sm font-headline-sm font-bold text-primary-container">{{ $listing->price()->format($locale) }}</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-title-md font-title-md font-semibold text-on-surface">{{ $listing->sector?->name }}</span>
                        @if ($listing->seatInfo())
                            <span class="text-body-md font-body-md text-on-surface-variant">{{ $listing->seatInfo() }}</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-lg bg-surface-container-low px-2.5 py-1 text-label-sm font-label-sm text-on-surface-variant">
                            <span class="material-symbols-outlined text-[16px]">confirmation_number</span>{{ trans_choice('event.tickets_count', $listing->quantity, ['count' => $listing->quantity]) }}
                        </span>
                        @if ($listing->is_adjacent && $listing->quantity > 1)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-tertiary-fixed/40 px-2.5 py-1 text-label-sm font-label-sm font-semibold text-on-tertiary-fixed-variant">
                                <span class="material-symbols-outlined text-[16px]">chair</span>{{ __('event.adjacent') }}
                            </span>
                        @endif
                    </div>
                    <a href="{{ auth()->check() ? route('checkout.show', $listing->id) : route('login') }}" wire:navigate
                       class="mt-space-xs flex h-11 items-center justify-center gap-space-xs rounded-xl bg-secondary-container text-title-md font-title-md font-bold text-on-secondary transition-colors hover:bg-secondary">
                        <span class="material-symbols-outlined text-[20px]">shopping_cart</span>{{ __('event.buy') }}
                    </a>
                </div>
            @empty
                <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
                    <span class="material-symbols-outlined text-[40px] text-outline">event_seat</span>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('event.no_listings') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

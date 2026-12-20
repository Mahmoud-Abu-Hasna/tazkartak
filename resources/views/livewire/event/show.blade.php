@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $e = $event;
    $icon = $e->category?->display_icon ?? 'confirmation_number';
    $currency = $e->country?->currency_code;
    $chev = $isRtl ? 'chevron_left' : 'chevron_right';
    // Split sectors into two tiers around the pitch for the schematic map.
    $half = (int) ceil($sectors->count() / 2);
    $topTier = $sectors->take($half);
    $bottomTier = $sectors->slice($half);
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    {{-- Breadcrumb --}}
    <nav class="flex flex-wrap items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
            <span class="material-symbols-outlined text-[16px]">home</span>{{ __('layout.header.all_events') }}
        </a>
        <span class="material-symbols-outlined text-[14px] text-outline">{{ $chev }}</span>
        @if ($e->category)
            <a href="{{ route('category', $e->category->slug) }}" wire:navigate class="transition-colors hover:text-primary">{{ $e->category->name }}</a>
            <span class="material-symbols-outlined text-[14px] text-outline">{{ $chev }}</span>
        @endif
        <span class="font-bold text-primary">{{ $e->matchTitle }}</span>
    </nav>

    {{-- Hero banner --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary-container to-primary p-space-lg text-on-primary shadow-xl sm:p-space-xl">
        @if ($e->posterUrl())
            {{-- Poster backdrop (LCP image): eager + high priority; the gradient keeps text contrast. --}}
            <div class="pointer-events-none absolute inset-0">
                <x-responsive-poster :event="$e" :eager="true" :alt="$e->matchTitle" sizes="(max-width:1024px) 100vw, 1200px" class="h-full w-full object-cover opacity-40" />
                <div class="absolute inset-0 bg-gradient-to-t from-primary via-primary/70 to-primary/40"></div>
            </div>
        @endif
        <div class="pointer-events-none absolute -top-24 -start-24 h-72 w-72 rounded-full bg-secondary-container/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 -end-20 h-72 w-72 rounded-full bg-tertiary-fixed/15 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-space-lg lg:flex-row lg:items-end lg:justify-between">
            <div class="flex flex-col gap-space-sm">
                {{-- Tag row --}}
                <div class="flex flex-wrap items-center gap-space-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-on-primary/10 px-space-sm py-1 text-label-md font-label-md font-semibold text-secondary-fixed">
                        <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $e->category?->name }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-tertiary-fixed/20 px-space-sm py-1 text-label-md font-label-md font-semibold text-tertiary-fixed">
                        <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' 1;">verified</span>{{ __('event.tag_resale') }}
                    </span>
                    @if ($e->is_featured)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-container/90 px-space-sm py-1 text-label-md font-label-md font-bold text-on-secondary">
                            <span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('event.tag_high_demand') }}
                        </span>
                    @endif
                </div>

                <h1 class="text-headline-md font-headline-md font-bold leading-tight sm:text-headline-lg sm:font-headline-lg">{{ $e->matchTitle }}</h1>

                <div class="flex flex-wrap items-center gap-x-space-md gap-y-space-xs text-body-md font-body-md text-surface-variant">
                    <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">event</span>{{ $e->starts_at?->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</span>
                    <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">schedule</span>{{ $e->starts_at?->locale($locale)->isoFormat('h:mm A') }}</span>
                    @if ($e->venue)
                        <span class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">stadium</span>{{ $e->venue->name }} · {{ $e->venue->city?->name }}</span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
                    <x-guarantee-badge size="lg" />
                    {{-- Share (copy link / native share) --}}
                    <div x-data="{ copied: false, async share() { const url = window.location.href; try { if (navigator.share) { await navigator.share({ title: document.title, url }); } else { await navigator.clipboard.writeText(url); this.copied = true; setTimeout(() => this.copied = false, 2000); } } catch (e) {} } }"
                         class="relative">
                        <button type="button" @click="share()"
                                class="flex h-10 items-center gap-1.5 rounded-full bg-on-primary/10 px-space-md text-label-md font-label-md font-semibold text-on-primary transition-colors hover:bg-on-primary/20">
                            <span class="material-symbols-outlined text-[18px]">ios_share</span>{{ __('event.share') }}
                        </button>
                        <span x-show="copied" x-cloak x-transition
                              class="absolute top-full mt-1 start-0 whitespace-nowrap rounded-lg bg-inverse-surface px-2.5 py-1 text-label-sm font-label-sm text-inverse-on-surface">
                            {{ __('event.share_copied') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Price-from card --}}
            @if ($priceFrom)
                <div class="w-full shrink-0 rounded-2xl bg-on-primary/10 p-space-md backdrop-blur-sm lg:w-auto lg:min-w-56">
                    <p class="text-label-md font-label-md text-surface-variant">{{ __('event.price_from') }}</p>
                    <p class="text-display-hero font-display-hero leading-none text-secondary-fixed">{{ $priceFrom->format($locale) }}</p>
                    <p class="mt-space-xs flex items-center gap-1.5 text-label-sm font-label-sm text-tertiary-fixed">
                        <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-tertiary-fixed opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-tertiary-fixed"></span></span>
                        {{ __('event.live_availability') }}
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- Trust strip --}}
    <section class="grid grid-cols-1 gap-space-md sm:grid-cols-3">
        <div class="flex flex-col gap-space-xs rounded-2xl border border-tertiary-container/60 bg-tertiary-container/30 p-space-md">
            <x-guarantee-badge size="sm" />
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('event.trust_guarantee_d') }}</p>
        </div>
        <div class="flex flex-col gap-space-xs rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md">
            <h2 class="flex items-center gap-1.5 text-title-md font-title-md font-bold text-primary-container">
                <span class="material-symbols-outlined text-[20px] text-emerald-brand-text" style="font-variation-settings:'FILL' 1;">verified_user</span>{{ __('event.trust_refund_t') }}
            </h2>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('event.trust_refund_d') }}</p>
        </div>
        <div class="flex flex-col gap-space-xs rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md">
            <h2 class="flex items-center gap-1.5 text-title-md font-title-md font-bold text-primary-container">
                <span class="material-symbols-outlined text-[20px] text-emerald-brand-text" style="font-variation-settings:'FILL' 1;">encrypted</span>{{ __('event.trust_bank_t') }}
            </h2>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('event.trust_bank_d') }}</p>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
        {{-- Map + filters --}}
        <div class="flex flex-col gap-space-lg lg:col-span-7">
            {{-- Smart filter panel --}}
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="mb-space-md flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
                        <span class="material-symbols-outlined text-[22px]">tune</span>{{ __('event.filters_smart') }}
                    </h2>
                    <button wire:click="resetFilters" class="flex items-center gap-1 text-label-md font-label-md font-semibold text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-[16px]">restart_alt</span>{{ __('event.reset') }}
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-qty">{{ __('event.ticket_count') }}</label>
                        <input wire:model.live="minQty" id="f-qty" type="number" min="1" max="10" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-sector">{{ __('event.sector') }}</label>
                        <x-form.select height="h-11" wire:model.live="sector" id="f-sector">
                            <option value="">{{ __('event.all_sectors') }}</option>
                            @foreach ($sectors as $s)
                                <option value="{{ $s->code }}">{{ $s->code }} — {{ $s->name }}</option>
                            @endforeach
                        </x-form.select>
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="f-max">{{ __('event.max_price') }} ({{ $currency }})</label>
                        <input wire:model.live.debounce.400ms="maxPrice" id="f-max" type="number" min="0" placeholder="—" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                    <label class="flex cursor-pointer select-none items-center justify-between gap-space-sm self-end rounded-xl bg-surface-container-low px-3 py-2.5">
                        <span class="text-body-md font-body-md text-on-surface">{{ __('event.adjacent_only') }}</span>
                        <x-form.checkbox wire:model.live="adjacentOnly" />
                    </label>
                </div>
            </div>

            {{-- Interactive venue map (SVG, codes from event_sectors) --}}
            <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="mb-space-xs flex items-center justify-between">
                    <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('event.map_title') }}</h2>
                    @if ($sector)
                        <button wire:click="selectSector(null)" class="flex items-center gap-1 text-label-md font-label-md font-semibold text-orange-brand-text hover:underline">
                            <span class="material-symbols-outlined text-[16px]">close</span>{{ __('event.clear_sector') }}
                        </button>
                    @endif
                </div>
                <p class="mb-space-md flex items-center gap-1.5 text-label-sm font-label-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-[16px] text-orange-brand-text">touch_app</span>{{ __('event.map_hint') }}
                </p>

                {{-- Dark stadium panel wrapper to match the design --}}
                <div class="rounded-2xl bg-primary-container p-space-md sm:p-space-lg">
                @if (in_array($resolved['kind'] ?? null, ['template', 'custom_svg'], true))
                    {{-- Path A: layout template (kind=template) or real per-venue floorplan (kind=custom_svg).
                         Clicks + highlight bind by data-sector; the codes still come from event_sectors (legend/filter/listings). --}}
                    <div class="cursor-pointer [&_svg]:w-full"
                         x-data="{ restyle() {
                             this.$root.querySelectorAll('[data-sector]').forEach(g => {
                                 const code = g.dataset.sector;
                                 g.style.opacity = ($wire.sector && $wire.sector !== code) ? '0.4' : '1';
                                 const shape = g.querySelector('rect,path,polygon');
                                 if (shape) {
                                     shape.setAttribute('stroke', $wire.sector === code ? '#FF6B00' : '#ffffff');
                                     shape.setAttribute('stroke-width', $wire.sector === code ? '4' : '1.5');
                                 }
                             });
                         } }"
                         x-init="restyle()" x-effect="restyle()"
                         @click="const g = $event.target.closest('[data-sector]'); if (g) $wire.selectSector(g.dataset.sector)">
                        @if ($resolved['kind'] === 'template')
                            <svg viewBox="0 0 400 300" class="w-full select-none" role="group" aria-label="{{ __('event.map_title') }}">
                                @include('components.seatmap.templates.'.$resolved['key'], ['sectors' => $sectorByCode, 'selected' => $sector])
                                @include('components.seatmap.price-bubble', ['key' => $resolved['key'], 'sectors' => $sectorByCode, 'selected' => $sector, 'locale' => $locale])
                            </svg>
                        @else
                            {!! $resolved['svg'] !!}
                        @endif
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
                                         stroke="{{ $sector === $s->code ? '#FF6B00' : '#ffffff' }}" stroke-width="{{ $sector === $s->code ? 4 : 1.5 }}"></polygon>
                                <text x="{{ $s->shape['lx'] }}" y="{{ $s->shape['ly'] + 5 }}" text-anchor="middle" fill="#ffffff" font-size="15" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                    @else
                        {{-- Fallback schematic tiers for events without stored geometry --}}
                        @foreach ($topTier as $i => $s)
                            @php $w = 360 / max($topTier->count(), 1); @endphp
                            <g wire:click="selectSector('{{ $s->code }}')" class="cursor-pointer" style="opacity: {{ $sector && $sector !== $s->code ? '0.4' : '1' }}">
                                <rect x="{{ 23 + $i * $w }}" y="30" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $s->color }}" stroke="{{ $sector === $s->code ? '#FF6B00' : 'transparent' }}" stroke-width="3"></rect>
                                <text x="{{ 20 + $i * $w + $w / 2 }}" y="65" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                        @foreach ($bottomTier as $i => $s)
                            @php $w = 360 / max($bottomTier->count(), 1); @endphp
                            <g wire:click="selectSector('{{ $s->code }}')" class="cursor-pointer" style="opacity: {{ $sector && $sector !== $s->code ? '0.4' : '1' }}">
                                <rect x="{{ 23 + $i * $w }}" y="210" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $s->color }}" stroke="{{ $sector === $s->code ? '#FF6B00' : 'transparent' }}" stroke-width="3"></rect>
                                <text x="{{ 20 + $i * $w + $w / 2 }}" y="245" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $s->code }}</text>
                            </g>
                        @endforeach
                    @endif
                </svg>
                @endif
                </div>

                {{-- Legend (same codes) with per-sector face prices --}}
                <div class="mt-space-md">
                    <p class="mb-space-xs text-label-md font-label-md font-semibold text-on-surface-variant">{{ __('event.legend_title') }}</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($sectors as $s)
                            <button wire:click="selectSector('{{ $s->code }}')"
                                    class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-start transition-colors {{ $sector === $s->code ? 'bg-surface-container-high' : 'hover:bg-surface-container-low' }}">
                                <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $s->color }}"></span>
                                <span class="text-label-md font-label-md font-bold text-on-surface">{{ $s->code }}</span>
                                <span class="truncate text-label-sm font-label-sm text-on-surface-variant">{{ $s->name }}</span>
                                @if ($s->basePrice())
                                    <span class="ms-auto whitespace-nowrap text-label-sm font-label-sm font-semibold text-primary-container">{{ $s->basePrice()->format($locale) }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Offers --}}
        <div class="flex flex-col gap-space-md lg:col-span-5">
            <div class="flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
                    <span class="material-symbols-outlined text-[22px]">local_activity</span>{{ __('event.offers_title') }}
                </h2>
                <span class="rounded-full bg-surface-container-high px-2.5 py-1 text-label-md font-label-md font-bold text-on-surface">{{ __('event.offers_count', ['count' => $listings->count()]) }}</span>
            </div>
            @if ($listings->isNotEmpty())
                <p class="-mt-space-xs flex items-center gap-1 text-label-sm font-label-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-[16px]">sort</span>{{ __('event.sort_cheapest') }}
                </p>
            @endif

            @forelse ($listings as $listing)
                @php
                    $face = $listing->sector?->base_price_minor;
                    $pm = (int) $listing->price_minor;
                    $discount = ($face && $pm < $face) ? (int) round(($face - $pm) / $face * 100) : null;
                    $isBest = $listing->id === $cheapestId;
                    $total = $totalsByListing[$listing->id] ?? ($pm * $listing->quantity);
                @endphp
                <div class="flex flex-col gap-space-sm rounded-2xl border p-space-md shadow-sm transition-shadow hover:shadow-md {{ $isBest ? 'border-secondary-container/70 bg-secondary-container/5' : 'border-surface-variant/40 bg-surface-container-lowest' }}">
                    {{-- Badge row --}}
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isBest)
                            <span class="inline-flex items-center gap-1 rounded-full bg-secondary-fixed px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-secondary-fixed-variant">
                                <span class="material-symbols-outlined text-[14px]">local_fire_department</span>{{ __('event.badge_best') }}
                            </span>
                        @endif
                        @if ($listing->quantity <= 2)
                            <span class="inline-flex items-center gap-1 rounded-full bg-error-container px-2.5 py-0.5 text-label-sm font-label-sm font-semibold text-on-error-container">
                                <span class="material-symbols-outlined text-[14px]">bolt</span>{{ __('event.badge_few_left') }}
                            </span>
                        @endif
                        @if ($discount)
                            <span class="inline-flex items-center gap-1 rounded-full bg-tertiary-container px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-tertiary-fixed">
                                <span class="material-symbols-outlined text-[14px]">trending_down</span>{{ __('event.discount', ['percent' => $discount]) }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-start justify-between gap-space-sm">
                        <div class="flex flex-col gap-0.5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-lowest px-2 py-0.5 text-label-sm font-label-sm font-bold text-on-surface"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $sectorByCode[$listing->sector?->code]?->color ?? '#241442' }}" aria-hidden="true"></span>{{ $listing->sector?->code }}</span>
                                <span class="text-title-md font-title-md font-semibold text-on-surface">{{ $listing->sector?->name }}</span>
                            </div>
                            @if ($listing->seatInfo())
                                <span class="text-body-md font-body-md text-on-surface-variant">{{ $listing->seatInfo() }}</span>
                            @endif
                        </div>
                        <div class="text-end">
                            <p class="text-headline-sm font-headline-sm font-bold text-primary-container">{{ $listing->price()->format($locale) }}</p>
                            <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('event.per_ticket') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 text-label-sm font-label-sm text-on-surface-variant">
                        <span class="inline-flex items-center gap-1 text-emerald-brand-text">
                            <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' 1;">verified</span>{{ __('event.seller_verified') }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('event.delivery_instant') }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">confirmation_number</span>{{ trans_choice('event.tickets_count', $listing->quantity, ['count' => $listing->quantity]) }}
                        </span>
                        @if ($listing->is_adjacent && $listing->quantity > 1)
                            <span class="inline-flex items-center gap-1 font-semibold text-on-tertiary-fixed-variant">
                                <span class="material-symbols-outlined text-[16px]">chair</span>{{ __('event.adjacent') }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-space-sm border-t border-surface-variant/40 pt-space-sm">
                        <div class="flex flex-col">
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('event.total_incl') }}</span>
                            <span class="text-title-md font-title-md font-bold text-on-surface">{{ \App\Support\Money::of($total, $listing->currency)->format($locale) }}</span>
                        </div>
                        <a href="{{ auth()->check() ? route('checkout.show', $listing->id) : route('login') }}" wire:navigate
                           class="flex h-11 items-center justify-center gap-space-xs rounded-xl bg-orange-brand-cta px-space-md text-[19px] leading-6 font-title-md font-bold text-on-secondary transition-colors hover:bg-secondary">
                            {{ __('event.choose') }}<span class="material-symbols-outlined text-[20px]">{{ $isRtl ? 'arrow_back' : 'arrow_forward' }}</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
                    <span class="material-symbols-outlined text-[40px] text-outline">event_seat</span>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('event.no_listings') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Escrow / buyer-protection explainer --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary to-primary-container p-space-lg text-on-primary shadow-xl sm:p-space-xl">
        <div class="pointer-events-none absolute -bottom-24 -start-16 h-64 w-64 rounded-full bg-tertiary-fixed/15 blur-3xl"></div>
        <div class="relative z-10 flex flex-col gap-space-md">
            <h2 class="flex items-center gap-space-xs text-title-md font-title-md font-bold sm:text-headline-sm sm:font-headline-sm">
                <span class="material-symbols-outlined text-[26px] text-secondary-fixed" style="font-variation-settings:'FILL' 1;">lock</span>{{ __('event.escrow_title') }}
            </h2>
            <p class="max-w-3xl text-body-lg font-body-lg text-surface-variant">{{ __('event.escrow_desc') }}</p>
            <div class="flex flex-wrap gap-space-sm pt-space-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-on-primary/10 px-space-md py-1.5 text-label-md font-label-md font-semibold">
                    <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">savings</span>{{ __('event.escrow_pill1') }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-on-primary/10 px-space-md py-1.5 text-label-md font-label-md font-semibold">
                    <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">published_with_changes</span>{{ __('event.escrow_pill2') }}
                </span>
            </div>
        </div>
    </section>
</div>

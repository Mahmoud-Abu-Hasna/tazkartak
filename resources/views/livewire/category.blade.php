@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $chev = $isRtl ? 'chevron_left' : 'chevron_right';
    $icon = $category->display_icon;
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
            <span class="material-symbols-outlined text-[16px]">home</span>{{ __('layout.header.all_events') }}
        </a>
        <span class="material-symbols-outlined text-[14px] text-outline">{{ $chev }}</span>
        <span class="font-bold text-primary">{{ $category->name }}</span>
    </nav>

    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary-container to-primary p-space-lg text-on-primary shadow-xl sm:p-space-xl">
        <div class="pointer-events-none absolute -top-24 -end-24 h-72 w-72 rounded-full bg-secondary-container/25 blur-3xl"></div>
        <div class="relative z-10 flex flex-col gap-space-md">
            <div class="flex flex-wrap items-center gap-space-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-on-primary/10 px-space-sm py-1 text-label-md font-label-md font-semibold text-secondary-fixed">
                    <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $category->name }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-tertiary-fixed/20 px-space-sm py-1 text-label-md font-label-md font-semibold text-tertiary-fixed">
                    <span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('browse.category.hero_available', ['count' => $total]) }}
                </span>
            </div>

            <div class="flex flex-col gap-space-xs">
                <h1 class="text-headline-md font-headline-md font-bold leading-tight sm:text-headline-lg sm:font-headline-lg">{{ __('browse.category.hero_title', ['category' => $category->name]) }}</h1>
                <p class="max-w-2xl text-body-lg font-body-lg text-surface-variant">{{ __('browse.category.hero_sub') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-space-md">
                <span class="inline-flex items-center gap-1.5 text-label-md font-label-md font-semibold text-tertiary-fixed">
                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings:'FILL' 1;">bolt</span>{{ __('browse.category.hero_instant') }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-label-md font-label-md font-semibold text-tertiary-fixed">
                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings:'FILL' 1;">verified_user</span>{{ __('browse.category.hero_refund') }}
                </span>
            </div>

            {{-- Sort --}}
            <div class="flex flex-wrap items-center gap-space-xs border-t border-on-primary/15 pt-space-md">
                <span class="text-label-md font-label-md text-surface-variant">{{ __('browse.category.sort_label') }}:</span>
                @foreach (['soonest', 'popular', 'cheapest'] as $s)
                    <button type="button" wire:click="setSort('{{ $s }}')"
                            class="rounded-full px-space-md py-1.5 text-label-md font-label-md font-semibold transition-colors {{ $sort === $s ? 'bg-on-primary text-primary' : 'bg-on-primary/10 text-surface-variant hover:bg-on-primary/20' }}">
                        {{ __("browse.category.sort_$s") }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Subcategory drill-down chips (family of the current category) --}}
    @if ($chipParent)
        <nav aria-label="{{ __('browse.category.subcategories_nav', ['category' => $chipParent->name]) }}"
             class="-mx-space-sm overflow-x-auto px-space-sm pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <ul class="flex w-max min-w-full items-center gap-2">
                @php $allActive = $category->id === $chipParent->id; @endphp
                <li>
                    <a href="{{ route('category', $chipParent->slug) }}" wire:navigate
                       @if ($allActive) aria-current="page" @endif
                       class="inline-flex items-center whitespace-nowrap rounded-full border px-space-md py-1.5 text-label-md font-label-md font-semibold transition-colors {{ $allActive ? 'border-primary-container bg-primary-container text-on-primary' : 'border-surface-variant/50 bg-surface-container-low text-on-surface-variant hover:text-on-surface' }}">
                        {{ __('browse.category.all') }}
                    </a>
                </li>
                @foreach ($chipChildren as $child)
                    @php $childActive = $category->id === $child->id; @endphp
                    <li>
                        <a href="{{ route('category', $child->slug) }}" wire:navigate
                           @if ($childActive) aria-current="page" @endif
                           class="inline-flex items-center whitespace-nowrap rounded-full border px-space-md py-1.5 text-label-md font-label-md font-semibold transition-colors {{ $childActive ? 'border-primary-container bg-primary-container text-on-primary' : 'border-surface-variant/50 bg-surface-container-low text-on-surface-variant hover:text-on-surface' }}">
                            {{ $child->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    {{-- Smart filter panel --}}
    <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
        <div class="mb-space-md flex items-center justify-between">
            <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
                <span class="material-symbols-outlined text-[22px]">tune</span>{{ __('browse.category.filters_title') }}
            </h2>
            @if ($this->hasActiveFilters())
                <button wire:click="resetFilters" class="flex items-center gap-1 text-label-md font-label-md font-semibold text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined text-[16px]">restart_alt</span>{{ __('browse.category.clear_all') }}
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-space-xs">
                <label class="text-label-md font-label-md font-semibold text-on-surface" id="f-club-label" for="f-club">{{ __('browse.category.f_club') }}</label>
                <x-form.searchable-select wire:model.live="club" id="f-club" aria-labelledby="f-club-label" :disabled="$clubs->isEmpty()"
                    :placeholder="__('browse.category.f_all_clubs')"
                    :options="array_merge([['value' => '', 'label' => __('browse.category.f_all_clubs')]], $clubOptions)" />
            </div>
            <div class="flex flex-col gap-space-xs">
                <label class="text-label-md font-label-md font-semibold text-on-surface" id="f-city-label" for="f-city">{{ __('browse.category.f_city') }}</label>
                <x-form.searchable-select wire:model.live="city" id="f-city" aria-labelledby="f-city-label"
                    :placeholder="__('browse.category.f_all_cities')"
                    :options="array_merge([['value' => '', 'label' => __('browse.category.f_all_cities')]], $cityOptions)" />
            </div>
            <div class="flex flex-col gap-space-xs">
                <label class="text-label-md font-label-md font-semibold text-on-surface" id="f-date-label" for="f-date">{{ __('browse.category.f_date') }}</label>
                <x-form.searchable-select wire:model.live="date" id="f-date" aria-labelledby="f-date-label" :searchable="false"
                    :options="collect(['all', 'week', 'month', 'past'])->map(fn ($d) => ['value' => $d, 'label' => __('browse.category.date_'.$d)])->all()" />
            </div>
            <div class="flex flex-col gap-space-xs">
                <label class="text-label-md font-label-md font-semibold text-on-surface" id="f-band-label" for="f-band">{{ __('browse.category.f_price') }}</label>
                <x-form.searchable-select wire:model.live="band" id="f-band" aria-labelledby="f-band-label" :searchable="false"
                    :options="collect(['all', 'value', 'mid', 'premium'])->map(fn ($b) => ['value' => $b, 'label' => __('browse.category.band_'.$b)])->all()" />
            </div>
        </div>

        {{-- Quick chips --}}
        <div class="mt-space-md flex flex-wrap items-center gap-2 border-t border-surface-variant/30 pt-space-md">
            @foreach (['derby' => 'local_fire_department', 'instant' => 'qr_code_2', 'adjacent' => 'chair', 'discount' => 'sell'] as $chip => $ci)
                <button type="button" wire:click="toggleChip('{{ $chip }}')"
                        class="inline-flex items-center gap-1.5 rounded-full border px-space-md py-1.5 text-label-md font-label-md font-semibold transition-colors {{ $this->{$chip} ? 'border-primary-container bg-primary-container text-on-primary' : 'border-surface-variant/50 bg-surface-container-low text-on-surface-variant hover:text-on-surface' }}">
                    <span class="material-symbols-outlined text-[16px]">{{ $ci }}</span>{{ __("browse.category.chip_$chip") }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Count line --}}
    <div class="flex items-center justify-between">
        <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
            <span class="material-symbols-outlined text-[22px]">{{ $date === 'past' ? 'history' : 'upcoming' }}</span>
            {{ $date === 'past' ? __('browse.category.past_title') : __('browse.category.upcoming_title') }}
        </h2>
        <span class="text-label-md font-label-md text-on-surface-variant">{{ __('browse.category.showing', ['shown' => $events->count(), 'total' => $total]) }}</span>
    </div>

    {{-- Grid --}}
    @if ($events->isNotEmpty())
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($events as $event)
                @if ($event->team_a_en && $event->team_b_en)
                    <x-match-card :event="$event" :past="$date === 'past'" :eager="$loop->first" />
                @else
                    <x-event-card :event="$event" :eager="$loop->first" />
                @endif
            @endforeach
        </div>
    @else
        <div class="flex flex-col items-center gap-space-md rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                <span class="material-symbols-outlined text-[36px]">search_off</span>
            </div>
            <p class="text-headline-sm font-headline-sm font-bold text-primary">{{ __('browse.category.empty_title') }}</p>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('browse.category.empty', ['country' => $country?->name ?? '—']) }}</p>
            @if ($this->hasActiveFilters())
                <button wire:click="resetFilters" class="flex h-11 items-center gap-2 rounded-xl bg-primary-container px-space-lg text-title-md font-title-md text-on-primary transition-colors hover:bg-primary">
                    <span class="material-symbols-outlined text-[20px]">restart_alt</span>{{ __('browse.category.empty_reset') }}
                </button>
            @endif
        </div>
    @endif

    {{-- Past matches (scores) --}}
    @if ($past->isNotEmpty())
        <section class="flex flex-col gap-space-md pt-space-sm">
            <div class="flex flex-col gap-0.5">
                <h2 class="flex items-center gap-2 text-title-md font-title-md font-bold text-primary-container">
                    <span class="material-symbols-outlined text-[22px]">history</span>{{ __('browse.category.past_title') }}
                </h2>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('browse.category.past_sub') }}</p>
            </div>
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($past as $event)
                    @if ($event->team_a_en && $event->team_b_en)
                        <x-match-card :event="$event" :past="true" />
                    @else
                        <x-event-card :event="$event" />
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- Trust --}}
    <section class="grid grid-cols-1 gap-space-md pt-space-sm sm:grid-cols-3">
        @foreach ([['verified_user', 'trust1'], ['payments', 'trust2'], ['support_agent', 'trust3']] as [$ti, $tk])
            <div class="flex flex-col gap-space-xs rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md">
                <h3 class="flex items-center gap-1.5 text-title-md font-title-md font-bold text-primary-container">
                    <span class="material-symbols-outlined text-[20px] text-emerald-brand-text" style="font-variation-settings:'FILL' 1;">{{ $ti }}</span>{{ __("browse.home.{$tk}_t") }}
                </h3>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __("browse.home.{$tk}_d") }}</p>
            </div>
        @endforeach
    </section>
</div>

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $next = $isRtl ? 'arrow_back' : 'arrow_forward';
    $catIcons = ['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'];
@endphp

<div class="flex w-full flex-col" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">

    {{-- ══ Hero + spotlight ══════════════════════════════════════════════ --}}
    <section class="relative py-space-md">
        <div class="pointer-events-none absolute -top-10 {{ $isRtl ? 'left-1/4' : 'right-1/4' }} h-80 w-80 rounded-full bg-primary-container/10 blur-3xl"></div>
        <div class="pointer-events-none absolute top-24 {{ $isRtl ? 'right-6' : 'left-6' }} h-72 w-72 rounded-full bg-secondary-container/10 blur-3xl"></div>

        @if ($hero)
            <div class="relative grid grid-cols-1 items-stretch gap-space-lg lg:grid-cols-12">
                {{-- Showcase (8) --}}
                <a href="{{ route('events.show', $hero->slug) }}" wire:navigate
                   class="group relative flex min-h-[420px] flex-col justify-between overflow-hidden rounded-3xl bg-primary p-space-lg shadow-xl sm:p-space-xl lg:col-span-8">
                    @if ($hero->posterUrl())
                        <img src="{{ $hero->posterUrl() }}" alt="{{ $hero->title }}" class="absolute inset-0 h-full w-full scale-105 object-cover opacity-40 mix-blend-luminosity transition-transform duration-700 group-hover:scale-100">
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-primary via-primary/80 to-transparent"></div>

                    <div class="relative z-10 flex flex-wrap items-center justify-between gap-space-sm">
                        <span class="inline-flex items-center gap-2 rounded-full bg-surface-container-lowest/15 px-3.5 py-1.5 text-label-md font-label-md font-bold text-on-primary backdrop-blur-md">
                            <span class="h-2.5 w-2.5 animate-ping rounded-full bg-secondary-container"></span>
                            {{ $hero->category?->name }} • {{ __('browse.home.hero_live') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-lowest/20 px-3 py-1 text-label-md font-label-md text-on-primary backdrop-blur-md">
                            <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">verified</span>{{ __('browse.home.hero_guarantee') }}
                        </span>
                    </div>

                    <div class="relative z-10 mt-auto max-w-2xl pt-space-lg">
                        <div class="mb-2 flex items-center gap-2 text-secondary-fixed">
                            <span class="material-symbols-outlined text-[20px]">{{ $catIcons[$hero->category?->slug] ?? 'confirmation_number' }}</span>
                            <span class="text-title-md font-title-md font-semibold">{{ $hero->venue?->name }} • {{ $hero->venue?->city?->name }}</span>
                        </div>
                        <h1 class="mb-space-sm text-display-hero-mobile font-display-hero-mobile font-bold leading-tight tracking-tight text-on-primary sm:text-display-hero sm:font-display-hero">{{ $hero->matchTitle }}</h1>
                        @if ($hero->description)
                            <p class="mb-space-md line-clamp-2 max-w-xl text-body-lg font-body-lg leading-relaxed text-primary-fixed">{{ $hero->description }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-space-md">
                            <span class="inline-flex h-12 items-center gap-2.5 rounded-xl bg-secondary-container px-7 text-body-lg font-title-md font-bold text-on-secondary shadow-lg transition-all group-hover:bg-secondary">
                                <span class="material-symbols-outlined text-[22px]">confirmation_number</span>{{ __('browse.home.hero_book') }}
                            </span>
                            <span class="inline-flex items-center gap-3 rounded-xl bg-primary-container/70 px-4 py-2.5 text-on-primary backdrop-blur-md">
                                <span class="material-symbols-outlined text-[20px] text-secondary-container">calendar_month</span>
                                <span class="flex flex-col">
                                    <span class="text-label-sm font-label-sm text-on-primary-container">{{ __('browse.home.hero_date') }}</span>
                                    <span class="text-label-md font-label-md font-bold">{{ $hero->starts_at?->locale($locale)->isoFormat('D MMM • h:mm A') }}</span>
                                </span>
                            </span>
                            <span class="inline-flex items-center gap-2 rounded-lg bg-surface-container-lowest/10 px-3 py-2 text-label-md font-label-md text-on-primary {{ $isRtl ? 'mr-auto' : 'ml-auto' }}">
                                <span class="material-symbols-outlined text-[18px] text-tertiary-fixed">local_fire_department</span>{{ __('browse.home.hero_available') }}
                            </span>
                        </div>
                    </div>
                </a>

                {{-- Spotlight (4) --}}
                @if ($spotlight)
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-3xl bg-surface-container-lowest p-space-lg shadow-md lg:col-span-4">
                        <div class="flex items-center justify-between pb-space-sm">
                            <span class="inline-flex items-center gap-1 rounded-full bg-secondary-fixed px-3 py-1 text-label-md font-label-md font-bold text-on-secondary-fixed">
                                <span class="material-symbols-outlined text-[16px]">{{ $catIcons[$spotlight->category?->slug] ?? 'confirmation_number' }}</span>{{ $spotlight->category?->name }}
                            </span>
                            <span class="text-label-md font-label-md text-outline">{{ $spotlight->venue?->city?->name }}</span>
                        </div>

                        <div class="relative my-space-xs h-44 overflow-hidden rounded-2xl bg-primary-container">
                            @if ($spotlight->posterUrl())
                                <img src="{{ $spotlight->posterUrl() }}" alt="{{ $spotlight->title }}" class="absolute inset-0 h-full w-full object-cover">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-primary via-primary/40 to-transparent"></div>
                            <div class="absolute inset-x-3 bottom-3 flex items-center justify-between text-on-primary">
                                @if ($spotlight->team_a_en)
                                    <span class="flex items-center gap-2">
                                        <span class="text-title-md font-title-md font-bold">{{ $spotlight->localized('team_a') }}</span>
                                        <span class="text-label-md font-label-md text-secondary-fixed">{{ __('browse.home.vs') }}</span>
                                        <span class="text-title-md font-title-md font-bold">{{ $spotlight->localized('team_b') }}</span>
                                    </span>
                                @else
                                    <span class="line-clamp-1 text-title-md font-title-md font-bold">{{ $spotlight->title }}</span>
                                @endif
                                <span class="rounded bg-secondary-container px-2 py-0.5 text-label-sm font-label-sm font-bold text-on-secondary">{{ $spotlight->starts_at?->locale($locale)->isoFormat('ddd') }}</span>
                            </div>
                        </div>

                        <div class="mt-2 flex flex-col gap-space-xs">
                            <div class="flex items-center gap-1.5 text-label-md font-label-md text-on-surface-variant">
                                <span class="material-symbols-outlined text-[18px]">stadium</span>{{ $spotlight->venue?->name }}
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <div>
                                    <span class="block text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.from') }}</span>
                                    <span class="text-headline-sm font-headline-sm font-bold text-primary">{{ $spotlight->priceFrom()?->format($locale) ?? __('browse.price_tba') }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-lg bg-surface-container-low px-2.5 py-1 text-label-md font-label-md font-bold text-on-tertiary-container">
                                    <span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('browse.home.spotlight_instant') }}
                                </span>
                            </div>
                            <a href="{{ route('events.show', $spotlight->slug) }}" wire:navigate class="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary text-body-md font-label-md font-bold text-on-primary transition-all hover:bg-primary-container">
                                {{ __('browse.home.spotlight_cta') }}<span class="material-symbols-outlined text-[18px]">{{ $next }}</span>
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @else
            {{-- Fallback hero when no featured events exist for this country --}}
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary-container to-primary p-space-lg text-on-primary shadow-xl sm:p-space-xl">
                <div class="relative z-10 flex max-w-2xl flex-col gap-space-sm">
                    <span class="inline-flex w-fit items-center gap-space-xs rounded-full bg-surface-container-lowest/10 px-3 py-1 text-label-md font-label-md font-bold text-secondary-fixed backdrop-blur-md">
                        <span class="material-symbols-outlined text-[18px]">verified_user</span>{{ __('browse.home.hero_badge') }}
                    </span>
                    <h1 class="text-display-hero-mobile font-display-hero-mobile font-bold leading-tight sm:text-display-hero sm:font-display-hero">{{ __('browse.home.hero_title') }}</h1>
                    <p class="max-w-xl text-body-lg font-body-lg text-surface-variant">{{ __('browse.home.hero_subtitle') }}</p>
                    <a href="{{ route('search') }}" wire:navigate class="mt-space-xs flex h-12 w-fit items-center gap-space-xs rounded-xl bg-secondary-container px-space-lg text-title-md font-title-md font-bold text-on-secondary shadow-md transition-all hover:bg-secondary">
                        <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('browse.home.browse_cta') }}
                    </a>
                </div>
            </div>
        @endif

        {{-- Discovery dock --}}
        <div class="mt-space-lg w-full rounded-2xl bg-surface-container-lowest p-space-md shadow-md">
            <div class="grid grid-cols-1 gap-space-sm md:grid-cols-5">
                {{-- City --}}
                <label class="flex items-center gap-2 rounded-xl bg-surface-container-low px-3.5 py-2 md:col-span-2">
                    <span class="material-symbols-outlined text-[22px] text-primary">location_on</span>
                    <span class="flex flex-1 flex-col">
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.home.dock_city') }}</span>
                        <div class="relative"><select onchange="if(this.value)window.location.href=this.value" class="w-full cursor-pointer appearance-none bg-transparent pe-6 text-body-md font-title-md font-semibold text-on-surface focus:outline-none">
                            <option value="{{ route('city.switch') }}" @selected(! $cityId)>{{ __('browse.home.dock_all_cities') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ route('city.switch', $city->id) }}" @selected($cityId === $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute end-0 top-1/2 -translate-y-1/2 text-[20px] text-outline" aria-hidden="true">expand_more</span></div>
                    </span>
                </label>
                {{-- Category --}}
                <label class="flex items-center gap-2 rounded-xl bg-surface-container-low px-3.5 py-2 md:col-span-2">
                    <span class="material-symbols-outlined text-[22px] text-primary">category</span>
                    <span class="flex flex-1 flex-col">
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.home.dock_category') }}</span>
                        <div class="relative"><select onchange="if(this.value)window.location.href=this.value" class="w-full cursor-pointer appearance-none bg-transparent pe-6 text-body-md font-title-md font-semibold text-on-surface focus:outline-none">
                            <option value="{{ route('search') }}">{{ __('browse.home.dock_all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ route('category', $category->slug) }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute end-0 top-1/2 -translate-y-1/2 text-[20px] text-outline" aria-hidden="true">expand_more</span></div>
                    </span>
                </label>
                {{-- Search --}}
                <a href="{{ route('search') }}" wire:navigate class="flex h-12 items-center justify-center gap-2 rounded-xl bg-primary text-body-md font-title-md font-bold text-on-primary shadow-sm transition-all hover:bg-secondary-container md:col-span-1">
                    <span class="material-symbols-outlined text-[20px]">search</span>{{ __('browse.home.dock_search') }}
                </a>
            </div>
        </div>
    </section>

    {{-- ══ Category quick-bar ════════════════════════════════════════════ --}}
    @if ($categories->isNotEmpty())
        <section class="py-space-md">
            <div class="grid grid-cols-2 gap-space-md sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('category', $category->slug) }}" wire:navigate
                       class="group flex flex-col items-center rounded-2xl bg-surface-container-lowest p-space-md text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md">
                        <span class="mb-2 flex h-14 w-14 items-center justify-center rounded-2xl bg-surface-container text-primary transition-colors group-hover:bg-primary group-hover:text-on-primary">
                            <span class="material-symbols-outlined text-[28px]">{{ $catIcons[$category->slug] ?? 'confirmation_number' }}</span>
                        </span>
                        <span class="text-title-md font-title-md font-bold text-on-surface">{{ $category->name }}</span>
                        <span class="mt-0.5 text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.home.cat_count', ['count' => $categoryCounts[$category->id] ?? 0]) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ══ Top selling this week ═════════════════════════════════════════ --}}
    @if ($topSelling->isNotEmpty())
        <section class="py-space-lg">
            <div class="mb-space-lg flex flex-col justify-between gap-space-md md:flex-row md:items-end">
                <div>
                    <div class="mb-1 flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-secondary-container"></span>
                        <span class="text-label-md font-label-md font-bold text-secondary-container">{{ __('browse.home.top_eyebrow') }}</span>
                    </div>
                    <h2 class="text-headline-lg-mobile font-headline-lg-mobile font-bold text-primary sm:text-headline-lg sm:font-headline-lg">{{ __('browse.home.top_title') }}</h2>
                </div>
                <a href="{{ route('search') }}" wire:navigate class="flex items-center gap-1 text-body-md font-title-md font-bold text-primary transition-colors hover:text-secondary-container">
                    {{ __('browse.home.top_view_all') }}<span class="material-symbols-outlined text-[18px]">{{ $next }}</span>
                </a>
            </div>
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($topSelling as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ══ League fixtures (versus rows) ═════════════════════════════════ --}}
    @if ($league->isNotEmpty())
        <section class="-mx-margin-mobile bg-surface-container-low px-margin-mobile py-space-lg md:-mx-margin md:px-margin">
            <div class="mb-space-lg flex flex-col justify-between gap-space-md md:flex-row md:items-center">
                <div class="flex items-center gap-space-md">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-primary text-on-primary shadow-md">
                        <span class="material-symbols-outlined text-[28px]">sports_soccer</span>
                    </span>
                    <div>
                        <h2 class="text-headline-lg-mobile font-headline-lg-mobile font-bold text-primary sm:text-headline-lg sm:font-headline-lg">{{ __('browse.home.league_title') }}</h2>
                        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('browse.home.league_subtitle') }}</p>
                    </div>
                </div>
                <span class="inline-flex w-fit items-center gap-1 rounded-lg bg-surface-container-lowest px-3 py-1.5 text-label-md font-label-md font-bold text-on-tertiary-container shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">verified_user</span>{{ __('browse.home.league_guarantee') }}
                </span>
            </div>
            <div class="flex flex-col gap-space-md">
                @foreach ($league as $match)
                    <div class="flex flex-col items-center justify-between gap-space-md rounded-2xl bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md lg:flex-row">
                        <div class="flex w-full items-center gap-4 lg:w-5/12">
                            <div class="flex flex-1 items-center justify-end gap-3">
                                <span class="text-title-md font-title-md font-bold text-on-surface">{{ $match->localized('team_a') }}</span>
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface-container text-label-md font-label-md font-bold text-primary shadow-inner">{{ \Illuminate\Support\Str::of($match->team_a_en)->after('Al ')->substr(0, 3)->upper() }}</span>
                            </div>
                            <div class="flex flex-col items-center rounded-xl bg-surface-container-low px-3 py-1">
                                <span class="text-headline-sm font-headline-sm font-bold text-secondary-container">{{ __('browse.home.vs') }}</span>
                                <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('browse.home.league_round') }}</span>
                            </div>
                            <div class="flex flex-1 items-center justify-start gap-3">
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface-container text-label-md font-label-md font-bold text-primary shadow-inner">{{ \Illuminate\Support\Str::of($match->team_b_en)->after('Al ')->substr(0, 3)->upper() }}</span>
                                <span class="text-title-md font-title-md font-bold text-on-surface">{{ $match->localized('team_b') }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col items-center gap-3 md:flex-row lg:flex-1 lg:justify-center">
                            <span class="flex items-center gap-2 text-label-md font-label-md text-on-surface-variant">
                                <span class="material-symbols-outlined text-[20px] text-primary">stadium</span>{{ $match->venue?->name }} • {{ $match->venue?->city?->name }}
                            </span>
                            <span class="flex items-center gap-2 text-label-md font-label-md text-on-surface-variant">
                                <span class="material-symbols-outlined text-[20px] text-primary">schedule</span>{{ $match->starts_at?->locale($locale)->isoFormat('ddd D MMM • h:mm A') }}
                            </span>
                        </div>
                        <div class="flex w-full items-center justify-between gap-space-md lg:w-auto lg:justify-end">
                            <div class="{{ $isRtl ? 'text-left' : 'text-right' }}">
                                <span class="block text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.from') }}</span>
                                <span class="text-headline-sm font-headline-sm font-bold text-primary">{{ $match->priceFrom()?->format($locale) ?? __('browse.price_tba') }}</span>
                            </div>
                            <a href="{{ route('events.show', $match->slug) }}" wire:navigate class="flex h-11 items-center gap-1.5 rounded-xl bg-primary px-6 text-body-md font-label-md font-bold text-on-primary shadow-sm transition-colors hover:bg-secondary-container">
                                {{ __('browse.home.league_pick_seats') }}<span class="material-symbols-outlined text-[18px]">{{ $next }}</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ══ Near you ══════════════════════════════════════════════════════ --}}
    @if ($local->isNotEmpty())
        <section class="py-space-lg">
            <div class="mb-space-lg flex flex-col justify-between gap-space-md md:flex-row md:items-end">
                <div>
                    <div class="mb-1 flex items-center gap-2 text-label-md font-label-md text-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px] text-secondary-container">near_me</span>
                        @if ($cityId && $cities->firstWhere('id', $cityId))
                            {{ __('browse.home.local_eyebrow', ['city' => $cities->firstWhere('id', $cityId)->name]) }}
                        @else
                            {{ __('browse.home.local_eyebrow_all', ['country' => $country?->name ?? '—']) }}
                        @endif
                    </div>
                    <h2 class="text-headline-lg-mobile font-headline-lg-mobile font-bold text-primary sm:text-headline-lg sm:font-headline-lg">{{ __('browse.home.local_title') }}</h2>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-space-lg md:grid-cols-3">
                @foreach ($local as $event)
                    <div class="flex flex-col overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm transition-all hover:shadow-lg">
                        <div class="relative h-52 bg-primary-container">
                            @if ($event->posterUrl())
                                <img src="{{ $event->posterUrl() }}" alt="{{ $event->title }}" class="absolute inset-0 h-full w-full object-cover">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-primary/80 to-transparent"></div>
                            <span class="absolute top-3 {{ $isRtl ? 'right-3' : 'left-3' }} inline-flex items-center gap-1 rounded-lg bg-surface-container-lowest/90 px-2.5 py-1 text-label-md font-label-md font-bold text-primary backdrop-blur-md">
                                <span class="material-symbols-outlined text-[16px] text-secondary-container">calendar_today</span>{{ $event->starts_at?->locale($locale)->isoFormat('D MMM') }}
                            </span>
                            <span class="absolute bottom-3 {{ $isRtl ? 'right-3' : 'left-3' }} rounded bg-primary-container/80 px-2 py-0.5 text-label-md font-label-md text-on-primary">{{ $event->venue?->name }} • {{ $event->venue?->city?->name }}</span>
                        </div>
                        <div class="flex flex-1 flex-col p-space-md">
                            <span class="mb-1 text-label-sm font-label-sm font-bold text-secondary-container">{{ $event->category?->name }}</span>
                            <h3 class="mb-2 line-clamp-1 text-title-md font-title-md font-bold text-on-surface">{{ $event->title }}</h3>
                            @if ($event->description)
                                <p class="mb-4 line-clamp-2 text-body-md font-body-md text-on-surface-variant">{{ $event->description }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between pt-3">
                                <div>
                                    <span class="block text-label-sm font-label-sm text-on-surface-variant">{{ __('browse.home.local_price') }}</span>
                                    <span class="text-headline-sm font-headline-sm font-bold text-primary">{{ $event->priceFrom()?->format($locale) ?? __('browse.price_tba') }}</span>
                                </div>
                                <a href="{{ route('events.show', $event->slug) }}" wire:navigate class="flex h-10 items-center rounded-xl bg-primary px-4 text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-secondary-container">{{ __('browse.home.local_book') }}</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ══ How it works + guarantee ══════════════════════════════════════ --}}
    <section class="-mx-margin-mobile bg-surface-container-low px-margin-mobile py-space-xl md:-mx-margin md:px-margin">
        <div class="mx-auto mb-space-xl max-w-2xl text-center">
            <span class="rounded-full bg-secondary-fixed px-3 py-1 text-label-md font-label-md font-bold text-secondary-container">{{ __('browse.home.how_badge') }}</span>
            <h2 class="mt-2 text-headline-lg-mobile font-headline-lg-mobile font-bold text-primary sm:text-headline-lg sm:font-headline-lg">{{ __('browse.home.how_title') }}</h2>
            <p class="mt-1 text-body-lg font-body-lg text-on-surface-variant">{{ __('browse.home.how_subtitle') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-space-lg md:grid-cols-2 lg:grid-cols-4">
            @php($steps = [
                ['n' => '1', 'icon' => 'verified', 'bg' => 'bg-primary text-on-primary', 'tag' => 'text-on-tertiary-container'],
                ['n' => '2', 'icon' => 'map', 'bg' => 'bg-secondary-container text-on-secondary', 'tag' => 'text-secondary-container'],
                ['n' => '3', 'icon' => 'lock', 'bg' => 'bg-primary text-on-primary', 'tag' => 'text-on-tertiary-container'],
                ['n' => '4', 'icon' => 'confirmation_number', 'bg' => 'bg-primary text-on-primary', 'tag' => 'text-on-tertiary-container'],
            ])
            @foreach ($steps as $s)
                <div class="flex flex-col justify-between rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm">
                    <div>
                        <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl text-headline-sm font-bold {{ $s['bg'] }}">{{ $s['n'] }}</span>
                        <h3 class="mb-2 text-title-md font-title-md font-bold text-primary">{{ __("browse.home.how{$s['n']}_t") }}</h3>
                        <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __("browse.home.how{$s['n']}_d") }}</p>
                    </div>
                    <div class="mt-4 flex items-center gap-1.5 pt-3 text-label-md font-label-md font-semibold {{ $s['tag'] }}">
                        <span class="material-symbols-outlined text-[18px]">{{ $s['icon'] }}</span>{{ __("browse.home.how{$s['n']}_tag") }}
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-space-lg flex flex-col items-center justify-between gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm lg:flex-row">
            <div class="flex items-center gap-space-md">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-tertiary-container text-tertiary-fixed">
                    <span class="material-symbols-outlined text-[32px]">shield</span>
                </span>
                <div>
                    <x-guarantee-badge size="md" class="mb-1" />
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('browse.home.how_guarantee_d') }}</p>
                </div>
            </div>
            <a href="{{ route('faq') }}" wire:navigate class="whitespace-nowrap rounded-xl bg-surface-container px-6 py-2.5 text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-high">{{ __('browse.home.how_guarantee_cta') }}</a>
        </div>
    </section>

    {{-- Payment methods + the app-download promo live in the global footer
         (adapted from the same Stitch design), so the home page closes on the
         how-it-works + guarantee section to avoid duplicating them. --}}
</div>

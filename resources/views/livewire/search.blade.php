@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $selectClass = 'h-10 rounded-xl bg-surface-container-low px-3 text-label-md font-label-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    {{-- Search panel --}}
    <div class="rounded-xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
        <div class="relative flex items-center">
            <span class="material-symbols-outlined pointer-events-none absolute {{ $isRtl ? 'right-4' : 'left-4' }} text-[22px] text-on-surface-variant">search</span>
            <input wire:model.live.debounce.400ms="q" type="search" autofocus placeholder="{{ __('layout.header.search_placeholder') }}"
                   class="h-12 w-full rounded-xl bg-surface-container-low {{ $isRtl ? 'pr-12 pl-10' : 'pl-12 pr-10' }} text-body-md font-body-md text-on-surface shadow-inner transition-all placeholder:text-on-surface-variant focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
            @if ($term !== '')
                <button type="button" wire:click="$set('q', '')" aria-label="{{ __('browse.category.clear_all') }}"
                        class="absolute {{ $isRtl ? 'left-3' : 'right-3' }} flex h-7 w-7 items-center justify-center rounded-full text-on-surface-variant transition-colors hover:bg-surface-container-high hover:text-on-surface">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            @endif
            <span wire:loading wire:target="q" class="absolute {{ $isRtl ? 'left-12' : 'right-12' }} text-label-sm text-on-surface-variant">…</span>
        </div>
        @if ($popular->isNotEmpty())
            <div class="mt-space-md flex flex-wrap items-center gap-2 border-t border-surface-variant/30 pt-space-sm">
                <span class="flex items-center gap-1.5 text-label-md font-label-md font-bold text-on-surface-variant">
                    <span class="material-symbols-outlined text-[18px] text-secondary-container">trending_up</span>{{ __('browse.search.popular') }}:
                </span>
                @foreach ($popular as $p)
                    <button type="button" wire:click="$set('q', @js($p))" class="rounded-full bg-surface-container px-3 py-1.5 text-label-md font-label-md text-on-surface transition-all hover:bg-primary-container hover:text-on-primary">{{ $p }}</button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($term === '')
        {{-- Prompt --}}
        <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                <span class="material-symbols-outlined text-[44px]">search</span>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.prompt_title') }}</h1>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('browse.search.prompt_desc') }}</p>
        </div>
    @else
        {{-- Results header --}}
        <div class="flex flex-col gap-0.5">
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.results_for', ['q' => $term]) }}</h1>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('browse.search.subtitle', ['count' => $results->count()]) }}</p>
        </div>

        {{-- Filter / sort bar --}}
        <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
            <div class="flex flex-wrap items-center gap-space-md">
                <label class="flex cursor-pointer select-none items-center gap-2 rounded-xl bg-surface-container-low px-3 py-2">
                    <input wire:model.live="available" type="checkbox" class="h-5 w-5 rounded accent-secondary-container">
                    <span class="text-label-md font-label-md text-on-surface">{{ __('browse.search.available_only') }}</span>
                </label>
                <select wire:model.live="city" class="{{ $selectClass }}">
                    <option value="">{{ __('browse.category.f_all_cities') }}</option>
                    @foreach ($cities as $ci)
                        <option value="{{ $ci->id }}">{{ $ci->name }}</option>
                    @endforeach
                </select>
                <select wire:model.live="cat" class="{{ $selectClass }}">
                    <option value="">{{ __('browse.search.f_all_cats') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->slug }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-1 {{ $isRtl ? 'sm:mr-auto' : 'sm:ml-auto' }}">
                    <span class="text-label-md font-label-md text-on-surface-variant">{{ __('browse.category.sort_label') }}:</span>
                    @foreach (['soonest', 'popular', 'cheapest'] as $s)
                        <button type="button" wire:click="setSort('{{ $s }}')"
                                class="rounded-full px-3 py-1.5 text-label-sm font-label-sm font-semibold transition-colors {{ $sort === $s ? 'bg-primary-container text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:text-on-surface' }}">
                            {{ __("browse.category.sort_$s") }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Applied filter chips --}}
            <div class="flex flex-wrap items-center gap-2 border-t border-surface-variant/30 pt-space-sm">
                <span class="text-label-md font-label-md font-semibold text-on-surface-variant">{{ __('browse.search.applied') }}:</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-primary-container/10 px-2.5 py-1 text-label-sm font-label-sm text-primary-container">
                    <span class="material-symbols-outlined text-[14px]">search</span>{{ $term }}
                    <button type="button" wire:click="$set('q', '')" class="hover:text-primary"><span class="material-symbols-outlined text-[14px]">close</span></button>
                </span>
                @if ($city)
                    <span class="inline-flex items-center gap-1 rounded-full bg-surface-container-high px-2.5 py-1 text-label-sm font-label-sm text-on-surface">
                        <span class="material-symbols-outlined text-[14px]">location_on</span>{{ $cities->firstWhere('id', $city)?->name }}
                        <button type="button" wire:click="$set('city', null)" class="hover:text-primary"><span class="material-symbols-outlined text-[14px]">close</span></button>
                    </span>
                @endif
                @if ($cat)
                    <span class="inline-flex items-center gap-1 rounded-full bg-surface-container-high px-2.5 py-1 text-label-sm font-label-sm text-on-surface">
                        <span class="material-symbols-outlined text-[14px]">category</span>{{ $categories->firstWhere('slug', $cat)?->name }}
                        <button type="button" wire:click="$set('cat', null)" class="hover:text-primary"><span class="material-symbols-outlined text-[14px]">close</span></button>
                    </span>
                @endif
                @if ($this->hasActiveFilters())
                    <button wire:click="resetFilters" class="ms-auto flex items-center gap-1 text-label-md font-label-md font-semibold text-on-surface-variant hover:text-on-surface">
                        <span class="material-symbols-outlined text-[16px]">restart_alt</span>{{ __('browse.category.clear_all') }}
                    </button>
                @endif
            </div>
        </div>

        @if ($results->isNotEmpty())
            <div class="flex flex-col gap-space-md">
                @foreach ($results as $event)
                    <x-event-row :event="$event" />
                @endforeach
            </div>
        @else
            {{-- Empty with suggestions --}}
            <div class="flex flex-col items-center gap-space-md rounded-2xl border border-surface-variant/50 bg-surface-container-lowest p-space-lg text-center shadow-sm sm:p-space-xl">
                <div class="relative flex h-24 w-24 items-center justify-center">
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                        <span class="material-symbols-outlined text-[44px]">search_off</span>
                    </div>
                    <div class="absolute -bottom-1 {{ $isRtl ? '-left-1' : '-right-1' }} flex h-8 w-8 items-center justify-center rounded-full bg-secondary-container text-on-secondary shadow-md">
                        <span class="material-symbols-outlined text-[18px]">priority_high</span>
                    </div>
                </div>
                <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.empty_title', ['q' => $term]) }}</h2>
                <p class="max-w-2xl text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('browse.search.empty_desc') }}</p>

                <div class="grid w-full max-w-4xl grid-cols-1 gap-space-md text-start md:grid-cols-3">
                    @php($sugg = [['spellcheck', 's1'], ['location_city', 's2'], ['public', 's3']])
                    @foreach ($sugg as [$icon, $k])
                        <div class="flex items-start gap-space-sm rounded-xl border border-surface-variant/40 bg-surface-container-low p-space-md">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
                                <span class="material-symbols-outlined text-[22px]">{{ $icon }}</span>
                            </div>
                            <div>
                                <h4 class="mb-1 text-body-lg font-body-lg font-bold text-on-surface">{{ __("browse.search.{$k}_t") }}</h4>
                                <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __("browse.search.{$k}_d") }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('home') }}" wire:navigate class="flex h-12 items-center gap-2 rounded-xl bg-primary-container px-space-lg text-title-md font-title-md text-on-primary transition-all hover:bg-primary">
                    <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('browse.search.browse_all') }}
                </a>
            </div>
        @endif
    @endif
</div>

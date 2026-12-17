@props([
    'countries' => [], 'cities' => [], 'venues' => [],
    'searchModel' => 'search',
    'countryModel' => 'country_id',
    'cityModel' => 'city_id',
    'venueModel' => 'venue_id',
    'dateFromModel' => 'dateFrom',
    'dateToModel' => 'dateTo',
    'clearAction' => 'clearFilters',
    'showVenue' => true,
])

@php
    $field = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $label = 'text-label-sm font-label-sm font-semibold text-on-surface-variant';
@endphp

<div {{ $attributes->merge(['class' => 'mb-space-md flex flex-col gap-space-sm rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-sm']) }}>
    {{-- Row 1: search + page-specific selects --}}
    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative sm:col-span-2">
            <span class="material-symbols-outlined pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-[20px] text-outline" aria-hidden="true">search</span>
            <input type="search" wire:model.live.debounce.400ms="{{ $searchModel }}" placeholder="{{ __('admin.filters.search') }}" aria-label="{{ __('admin.filters.search') }}"
                   class="{{ $field }} ps-10">
        </div>
        {{ $slot }}
    </div>

    {{-- Row 2: location cascade --}}
    <div class="grid grid-cols-1 gap-space-sm {{ $showVenue ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
        <x-form.searchable-select wire:model="{{ $countryModel }}" icon="public" :options="$countries" :clears="[$cityModel, $venueModel]" :placeholder="__('admin.filters.country')" />
        <x-form.searchable-select wire:model="{{ $cityModel }}" icon="location_city" :options="$cities" parent-model="{{ $countryModel }}" :clears="[$venueModel]" :placeholder="__('admin.filters.city')" />
        @if ($showVenue)
            <x-form.searchable-select wire:model="{{ $venueModel }}" icon="stadium" :options="$venues" parent-model="{{ $cityModel }}" :placeholder="__('admin.filters.venue')" />
        @endif
    </div>

    {{-- Row 3: date range + clear --}}
    <div class="flex flex-wrap items-end gap-space-sm">
        <label class="flex min-w-[9rem] flex-1 flex-col gap-1 sm:flex-none">
            <span class="{{ $label }}">{{ __('admin.filters.date_from') }}</span>
            <input type="date" wire:model.live="{{ $dateFromModel }}" class="{{ $field }}">
        </label>
        <label class="flex min-w-[9rem] flex-1 flex-col gap-1 sm:flex-none">
            <span class="{{ $label }}">{{ __('admin.filters.date_to') }}</span>
            <input type="date" wire:model.live="{{ $dateToModel }}" class="{{ $field }}">
        </label>
        <button type="button" wire:click="{{ $clearAction }}"
                class="inline-flex h-11 w-full items-center justify-center gap-1 rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary-container sm:ms-auto sm:w-auto">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_alt_off</span>{{ __('admin.filters.clear') }}
        </button>
    </div>
</div>

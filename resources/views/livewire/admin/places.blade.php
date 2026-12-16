@php
    $field = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $visibleCities = $country_id
        ? array_values(array_filter($cityOptions, fn ($o) => (string) ($o['parent'] ?? '') === (string) $country_id))
        : $cityOptions;
@endphp
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.places.title')" :subtitle="__('admin.places.subtitle')" icon="location_city">
    <div class="flex flex-col gap-space-md">
    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif
    @if (session('admin_error'))
        <div class="flex items-center gap-2 rounded-xl border border-error/30 bg-error-container/40 px-space-md py-space-sm text-label-md font-label-md text-on-error-container" role="alert">
            <span class="material-symbols-outlined text-[18px]">error</span>{{ session('admin_error') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="grid grid-cols-1 gap-space-sm rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-sm sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto]">
        <div class="relative">
            <span class="material-symbols-outlined pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-[20px] text-outline" aria-hidden="true">search</span>
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('admin.places.search_placeholder') }}" aria-label="{{ __('admin.places.search_placeholder') }}" class="{{ $field }} ps-10">
        </div>
        <x-form.searchable-select height="h-11" wire:model.live="country_id" :aria-label="__('admin.places.country')"
            :placeholder="__('admin.places.all_countries')"
            :options="array_merge([['value' => '', 'label' => __('admin.places.all_countries')]], $countryOptions)" />
        <x-form.searchable-select height="h-11" wire:model.live="city_id" :aria-label="__('admin.places.city')"
            :placeholder="__('admin.places.all_cities')"
            :options="array_merge([['value' => '', 'label' => __('admin.places.all_cities')]], $visibleCities)" />
        <button type="button" wire:click="clearFilters"
                class="inline-flex h-11 items-center justify-center gap-1 rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary-container sm:col-span-2 lg:col-span-1">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_alt_off</span>{{ __('admin.places.clear_filters') }}
        </button>
    </div>

    {{-- Venues --}}
    <div class="overflow-hidden rounded-xl border border-surface-variant/60">
        @forelse ($venues as $venue)
            <div wire:key="venue-{{ $venue->id }}" class="flex flex-col gap-space-sm border-b border-surface-variant/50 p-space-md last:border-b-0 hover:bg-surface-container-low/50">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-container/10 text-primary-container"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">stadium</span></span>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-semibold text-on-surface">{{ $venue->name }}</span>
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $venue->city?->country?->flag }} {{ $venue->city?->name }} · {{ $venue->city?->country?->code }}</span>
                    </div>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $venue->events_count }} {{ __('admin.places.events_count') }}</span>
                    @can('manage-places')
                    <button type="button" wire:click="toggleVenue({{ $venue->id }})" class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" aria-pressed="{{ $venue->is_active ? 'true' : 'false' }}">
                        <x-admin.pill :tone="$venue->is_active ? 'success' : 'neutral'" :icon="$venue->is_active ? 'toggle_on' : 'toggle_off'">{{ __('admin.places.active') }}</x-admin.pill>
                    </button>
                    @else
                    <span class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                        <x-admin.pill :tone="$venue->is_active ? 'success' : 'neutral'" :icon="$venue->is_active ? 'toggle_on' : 'toggle_off'">{{ __('admin.places.active') }}</x-admin.pill>
                    </span>
                    @endcan
                    @if ($editingVenueId !== $venue->id)
                        @can('manage-places')
                        <button type="button" wire:click="editVenue({{ $venue->id }})" class="flex h-9 w-9 items-center justify-center rounded-lg bg-surface-container-high text-primary hover:bg-surface-container-highest" title="{{ __('admin.places.edit_venue') }}" aria-label="{{ __('admin.places.edit_venue') }}">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                        </button>
                        @endcan
                    @endif
                    @can('manage-places')
                    <button type="button" wire:click="deleteVenue({{ $venue->id }})" class="flex h-9 w-9 items-center justify-center rounded-lg text-error hover:bg-error-container/40" title="{{ __('admin.places.delete') }}" aria-label="{{ __('admin.places.delete') }}">
                        <span class="material-symbols-outlined text-[20px]">delete</span>
                    </button>
                    @endcan
                </div>
                @if ($editingVenueId === $venue->id)
                    <div class="flex flex-col gap-space-sm rounded-xl border border-dashed border-outline-variant bg-surface-container-lowest p-space-sm">
                        <label class="flex flex-col gap-space-xs">
                            <span id="pl-default-layout-label" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.places.default_layout') }}</span>
                            <x-form.searchable-select height="h-10" wire:model.live="default_layout_key" aria-labelledby="pl-default-layout-label" :error="$errors->has('default_layout_key')"
                                :placeholder="__('admin.events.layout_none')"
                                :options="array_merge([['value' => '', 'label' => __('admin.events.layout_none')]], $templates)" />
                        </label>
                        @error('default_layout_key') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror

                        {{-- Live shape preview (bare template, no sectors) --}}
                        <figure class="m-0 flex flex-col gap-space-xs">
                            <figcaption class="flex items-center gap-1.5 text-label-sm font-label-sm font-semibold text-on-surface-variant">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">map</span>{{ __('admin.places.preview') }}
                            </figcaption>
                            <div class="w-full max-w-md overflow-hidden rounded-xl border border-surface-variant/60 bg-surface-container-low p-space-sm shadow-ambient">
                                <div class="aspect-[4/3] w-full">
                                    @if ($default_layout_key && collect($templates)->contains('value', $default_layout_key))
                                        <svg wire:key="shape-preview-{{ $default_layout_key }}" viewBox="0 0 400 300" class="h-full w-full select-none" role="img" aria-label="{{ __('admin.places.preview') }}">
                                            @include('components.seatmap.templates.'.$default_layout_key, ['sectors' => [], 'selected' => null])
                                        </svg>
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-outline-variant text-center">
                                            <span class="material-symbols-outlined text-[36px] text-outline" aria-hidden="true">grid_off</span>
                                            <p class="px-space-sm text-label-md font-label-md text-on-surface-variant">{{ __('admin.places.preview_empty') }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </figure>
                        <div class="flex items-center gap-space-sm">
                            <button type="button" wire:click="saveVenue" class="inline-flex h-10 items-center gap-1 rounded-lg bg-secondary-container px-space-md text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary">
                                <span class="material-symbols-outlined text-[18px]">save</span>{{ __('admin.places.save_venue') }}
                            </button>
                            <button type="button" wire:click="cancelVenueEdit" class="inline-flex h-10 items-center rounded-lg bg-surface-container px-space-md text-label-md font-label-md font-bold text-primary hover:bg-surface-container-high">
                                {{ __('admin.events.cancel') }}
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">stadium</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.places.empty_venues') }}</p>
            </div>
        @endforelse
    </div>
    @if ($venues->hasPages())
        <div>{{ $venues->links() }}</div>
    @endif

    {{-- Add venue --}}
    @can('manage-places')
    <div class="flex flex-col gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-md">
        <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <x-form.searchable-select height="h-10" wire:model="newVenue.city_id" :aria-label="__('admin.places.city')" :error="$errors->has('newVenue.city_id')"
                :placeholder="__('admin.places.city')" :options="$cityOptions" />
            <input wire:model="newVenue.name_ar" dir="rtl" placeholder="{{ __('admin.places.name_ar') }}" aria-label="{{ __('admin.places.name_ar') }}" class="h-10 rounded-lg bg-surface-container-low px-3 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
            <input wire:model="newVenue.name_en" dir="ltr" placeholder="{{ __('admin.places.name_en') }}" aria-label="{{ __('admin.places.name_en') }}" class="h-10 rounded-lg bg-surface-container-low px-3 text-start text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
            <button type="button" wire:click="addVenue" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                <span class="material-symbols-outlined text-[18px]">add</span>{{ __('admin.places.add_venue') }}
            </button>
        </div>
        @error('newVenue.city_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
        @error('newVenue.name_ar') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
        @error('newVenue.name_en') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
    </div>
    @endcan
    </div>
    </x-admin.panel>
</div>

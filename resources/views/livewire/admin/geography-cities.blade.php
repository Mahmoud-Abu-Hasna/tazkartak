{{-- Component: App\Livewire\Admin\GeographyCities. Per-country cities; each city's places collapse. --}}
<div class="flex flex-col gap-space-md">
    <a href="{{ route('admin.geography') }}" wire:navigate
       class="inline-flex w-fit items-center gap-1 rounded-lg text-label-md font-label-md font-bold text-primary-container hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
        <span class="material-symbols-outlined text-[18px] rtl:-scale-x-100" aria-hidden="true">chevron_left</span>
        {{ __('admin.geography.back_to_countries') }}
    </a>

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

    <x-admin.panel :title="$country->flag.' '.$country->name" :subtitle="__('admin.geography.cities').' · '.$cities->count()" icon="location_city">

        {{-- Add city --}}
        @can('manage-geography')
        <div class="mb-space-md flex flex-col gap-space-xs rounded-xl border border-dashed border-outline-variant p-space-md">
            <div class="grid grid-cols-1 items-end gap-space-sm sm:grid-cols-[1fr_1fr_auto]">
                <label class="flex flex-col gap-1 text-label-sm font-label-sm text-on-surface-variant">
                    {{ __('admin.geography.name_ar') }}
                    <input wire:model="newCity.name_ar" dir="rtl" class="h-10 rounded-lg bg-surface-container-low px-3 text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary-container @error('newCity.name_ar') ring-2 ring-error @enderror">
                </label>
                <label class="flex flex-col gap-1 text-label-sm font-label-sm text-on-surface-variant">
                    {{ __('admin.geography.name_en') }}
                    <input wire:model="newCity.name_en" dir="ltr" class="h-10 rounded-lg bg-surface-container-low px-3 text-start text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary-container @error('newCity.name_en') ring-2 ring-error @enderror">
                </label>
                <button type="button" wire:click="addCity" wire:loading.attr="disabled" wire:target="addCity"
                        class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-secondary-container px-space-md text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary disabled:opacity-60">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.geography.add_city') }}
                </button>
            </div>
            @error('newCity.name_ar') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
            @error('newCity.name_en') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
        </div>
        @endcan

        <x-admin.hint class="mb-space-md">{{ __('admin.geography.venues_managed_in_places') }}</x-admin.hint>

        <div class="flex flex-col gap-space-sm">
            @forelse ($cities as $city)
                <div wire:key="city-{{ $city->id }}" x-data="{ open: false }" class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest">
                    <div class="flex flex-wrap items-center gap-space-sm p-space-sm">
                        <span class="material-symbols-outlined text-[20px] text-outline" aria-hidden="true">location_city</span>
                        <span class="min-w-0 flex-1 font-semibold text-on-surface">{{ $city->name }}</span>
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $city->venues_count }} {{ __('admin.geography.venues_count') }}</span>
                        @can('manage-geography')
                        <button type="button" wire:click="toggleCity({{ $city->id }})" class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" aria-pressed="{{ $city->is_active ? 'true' : 'false' }}">
                            <x-admin.pill :tone="$city->is_active ? 'success' : 'neutral'" :icon="$city->is_active ? 'toggle_on' : 'toggle_off'">{{ $city->is_active ? __('admin.geography.active') : __('admin.geography.inactive') }}</x-admin.pill>
                        </button>
                        @else
                        <span class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                            <x-admin.pill :tone="$city->is_active ? 'success' : 'neutral'" :icon="$city->is_active ? 'toggle_on' : 'toggle_off'">{{ $city->is_active ? __('admin.geography.active') : __('admin.geography.inactive') }}</x-admin.pill>
                        </span>
                        @endcan
                        @can('manage-geography')
                        <button type="button" wire:click="deleteCity({{ $city->id }})" class="flex h-9 w-9 items-center justify-center rounded-lg text-error hover:bg-error-container/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-error" title="{{ __('admin.geography.delete') }}" aria-label="{{ __('admin.geography.delete') }}">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                        </button>
                        @endcan
                        <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="city-places-{{ $city->id }}"
                                class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container"
                                title="{{ __('admin.geography.places') }}" aria-label="{{ __('admin.geography.places') }}: {{ $city->name }}">
                            <span class="material-symbols-outlined text-[22px] transition-transform duration-200 motion-reduce:transition-none" :class="open && 'rotate-180'" aria-hidden="true">expand_more</span>
                        </button>
                    </div>

                    <div id="city-places-{{ $city->id }}" x-show="open" x-collapse x-cloak>
                        <div class="border-t border-surface-variant/50 bg-surface-container-low px-space-md py-space-sm">
                            <p class="mb-1 flex items-center gap-1 text-label-sm font-label-sm font-bold text-outline">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">stadium</span>{{ __('admin.geography.places') }}
                            </p>
                            @forelse ($city->venues as $venue)
                                <div wire:key="gv-{{ $venue->id }}" class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/50 py-2 first:border-t-0">
                                    <span class="material-symbols-outlined text-[18px] text-outline" aria-hidden="true">stadium</span>
                                    <span class="min-w-0 flex-1 text-body-md font-body-md text-on-surface">{{ $venue->name }}</span>
                                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $venue->events_count }} {{ __('admin.geography.events_count') }}</span>
                                    <x-admin.pill :tone="$venue->is_active ? 'success' : 'neutral'">{{ $venue->is_active ? __('admin.geography.active') : __('admin.geography.inactive') }}</x-admin.pill>
                                </div>
                            @empty
                                <p class="py-1 text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.geography.empty_venues') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                    <span class="material-symbols-outlined text-[40px] text-outline" aria-hidden="true">location_city</span>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.geography.empty_cities') }}</p>
                </div>
            @endforelse
        </div>
    </x-admin.panel>
</div>

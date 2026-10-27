@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.places.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.places.subtitle') }}</p>
    </div>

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

    <div class="grid grid-cols-1 gap-space-md lg:grid-cols-2">
        {{-- Cities --}}
        <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm">
            <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('admin.places.cities') }}</h3>

            <div class="flex flex-col divide-y divide-surface-variant/50">
                @forelse ($cities as $city)
                    <div class="flex items-center gap-space-sm py-2">
                        <span class="text-[18px]">{{ $city->country?->flag }}</span>
                        <div class="flex flex-1 flex-col">
                            <span class="font-semibold text-on-surface">{{ $city->name }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $city->country?->code }} · {{ $city->venues_count }} {{ __('admin.places.venues') }}</span>
                        </div>
                        <button wire:click="toggleCity({{ $city->id }})" class="text-on-surface-variant hover:text-on-surface" title="{{ __('admin.places.active') }}">
                            <span class="material-symbols-outlined text-[22px] {{ $city->is_active ? 'text-on-tertiary-container' : 'text-outline' }}">{{ $city->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                        </button>
                        <button wire:click="deleteCity({{ $city->id }})" class="text-error hover:underline"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                    </div>
                @empty
                    <p class="py-2 text-body-md font-body-md text-on-surface-variant">{{ __('admin.places.empty_cities') }}</p>
                @endforelse
            </div>

            <div class="grid grid-cols-1 gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-md sm:grid-cols-4">
                <select wire:model="newCity.country_id" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <option value="">{{ __('admin.places.country') }}</option>
                    @foreach ($countries as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
                <input wire:model="newCity.name_ar" dir="rtl" placeholder="{{ __('admin.places.name_ar') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                <input wire:model="newCity.name_en" dir="ltr" placeholder="{{ __('admin.places.name_en') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-left text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                <button wire:click="addCity" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary-container px-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                    <span class="material-symbols-outlined text-[18px]">add</span>{{ __('admin.places.add_city') }}
                </button>
            </div>
            @error('newCity.country_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
            @error('newCity.name_en') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
        </div>

        {{-- Venues --}}
        <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm">
            <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('admin.places.venues') }}</h3>

            <div class="flex flex-col divide-y divide-surface-variant/50">
                @forelse ($venues as $venue)
                    <div class="flex items-center gap-space-sm py-2">
                        <div class="flex flex-1 flex-col">
                            <span class="font-semibold text-on-surface">{{ $venue->name }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $venue->city?->name }} · {{ $venue->city?->country?->code }} · {{ $venue->events_count }} {{ __('admin.nav_events') }}</span>
                        </div>
                        <button wire:click="toggleVenue({{ $venue->id }})" class="text-on-surface-variant hover:text-on-surface" title="{{ __('admin.places.active') }}">
                            <span class="material-symbols-outlined text-[22px] {{ $venue->is_active ? 'text-on-tertiary-container' : 'text-outline' }}">{{ $venue->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                        </button>
                        <button wire:click="deleteVenue({{ $venue->id }})" class="text-error hover:underline"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                    </div>
                @empty
                    <p class="py-2 text-body-md font-body-md text-on-surface-variant">{{ __('admin.places.empty_venues') }}</p>
                @endforelse
            </div>

            <div class="grid grid-cols-1 gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-md sm:grid-cols-4">
                <select wire:model="newVenue.city_id" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <option value="">{{ __('admin.places.city') }}</option>
                    @foreach ($cities as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->country?->code }})</option>@endforeach
                </select>
                <input wire:model="newVenue.name_ar" dir="rtl" placeholder="{{ __('admin.places.name_ar') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                <input wire:model="newVenue.name_en" dir="ltr" placeholder="{{ __('admin.places.name_en') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-left text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                <button wire:click="addVenue" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary-container px-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                    <span class="material-symbols-outlined text-[18px]">add</span>{{ __('admin.places.add_venue') }}
                </button>
            </div>
            @error('newVenue.city_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
            @error('newVenue.name_en') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

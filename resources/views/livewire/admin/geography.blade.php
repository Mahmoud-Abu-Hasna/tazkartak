{{-- Component: App\Livewire\Admin\Geography. Countries table + add/edit form; cities are managed on the per-country page. --}}
@php
    $inputCls = 'w-full h-11 rounded-xl bg-surface-container-low px-3 text-start text-body-md font-body-md text-on-surface focus:ring-2 focus:ring-primary-container focus:outline-none disabled:cursor-not-allowed disabled:opacity-60';
    $labelCls = 'text-label-md font-label-md font-semibold text-on-surface';
    $fields = [
        ['code', 'text', 'ltr'], ['name_ar', 'text', 'rtl'], ['name_en', 'text', 'ltr'],
        ['currency_code', 'text', 'ltr'], ['currency_exponent', 'number', 'ltr'], ['vat_bps', 'number', 'ltr'],
        ['dial_code', 'text', 'ltr'], ['sort_order', 'number', 'ltr'],
    ];
@endphp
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

    <x-admin.panel :title="__('admin.geography.title')" :subtitle="__('admin.geography.subtitle')" icon="public">
        <x-slot:actions>
            @can('manage-geography')
            <button type="button" wire:click="createCountry"
                    class="inline-flex h-11 items-center gap-1 rounded-xl bg-secondary-container px-space-md text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.geography.add_country') }}
            </button>
            @endcan
        </x-slot:actions>

        @if ($editingCountryId !== null)
            <form wire:submit.prevent="saveCountry" wire:key="country-form"
                  class="mb-space-md flex flex-col gap-space-md rounded-xl border border-dashed border-outline-variant bg-surface-container-lowest p-space-md">
                <div class="flex items-center gap-space-sm">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container/10 text-primary-container"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $editingCountryId === 0 ? 'add_location_alt' : 'edit_location_alt' }}</span></span>
                    <h3 class="text-title-md font-title-md font-bold text-on-surface">
                        @if ($editingCountryId === 0) {{ __('admin.geography.add_country') }} @else {{ __('admin.geography.edit_country') }} @endif
                    </h3>
                </div>

                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($fields as [$key, $type, $dir])
                        @php($locked = $currencyLocked && in_array($key, ['currency_code', 'currency_exponent'], true))
                        <div class="flex flex-col gap-space-xs" wire:key="field-{{ $key }}">
                            <label for="cf-{{ $key }}" class="{{ $labelCls }}">{{ __('admin.geography.'.($key === 'vat_bps' ? 'vat' : $key)) }}</label>
                            <input id="cf-{{ $key }}" type="{{ $type }}" dir="{{ $dir }}" wire:model="form.{{ $key }}"
                                   @if ($key === 'code') maxlength="2" autocapitalize="characters" @endif
                                   @if ($key === 'currency_code') maxlength="3" autocapitalize="characters" @endif
                                   @if ($key === 'currency_exponent') min="0" max="4" inputmode="numeric" @endif
                                   @if ($key === 'vat_bps') min="0" max="10000" inputmode="numeric" @endif
                                   @if ($key === 'sort_order') min="0" inputmode="numeric" @endif
                                   @if ($key === 'dial_code') placeholder="+966" @endif
                                   @disabled($locked)
                                   @if ($locked) aria-describedby="cf-locked-note" @endif
                                   class="{{ $inputCls }} {{ in_array($key, ['code', 'currency_code'], true) ? 'uppercase' : '' }} @error('form.'.$key) ring-2 ring-error @enderror">
                            @if ($key === 'vat_bps')
                                <p class="text-label-sm font-label-sm text-on-surface-variant" dir="ltr">1500 = 15%</p>
                            @endif
                            @error('form.'.$key) <p class="text-label-sm font-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <div class="flex flex-col gap-space-xs">
                        <label id="cf-default_locale-label" for="cf-default_locale" class="{{ $labelCls }}">{{ __('admin.geography.default_locale') }}</label>
                        <div dir="ltr">
                            <x-form.searchable-select id="cf-default_locale" aria-labelledby="cf-default_locale-label" wire:model="form.default_locale" :searchable="false" :error="$errors->has('form.default_locale')"
                                :options="collect($supportedLocales)->map(fn ($loc) => ['value' => $loc, 'label' => strtoupper($loc)])->all()" />
                        </div>
                        @error('form.default_locale') <p class="text-label-sm font-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($currencyLocked)
                    <p id="cf-locked-note" class="flex items-start gap-2 rounded-xl bg-surface-container px-space-md py-space-sm text-label-md font-label-md text-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>{{ __('admin.geography.currency_locked') }}
                    </p>
                @endif

                <label class="inline-flex w-fit cursor-pointer items-center gap-2 text-label-md font-label-md font-semibold text-on-surface">
                    <input type="checkbox" wire:model="form.is_active" class="h-5 w-5 rounded border-outline-variant text-primary-container focus:ring-2 focus:ring-primary-container">
                    {{ __('admin.geography.active') }}
                </label>
                @error('form.is_active') <p class="text-label-sm font-label-sm text-error" role="alert">{{ $message }}</p> @enderror

                <div class="flex flex-wrap items-center gap-space-sm">
                    <button type="button" wire:click="saveCountry" wire:loading.attr="disabled" wire:target="saveCountry"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary hover:bg-primary disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.geography.save') }}
                    </button>
                    <button type="button" wire:click="cancelCountry"
                            class="inline-flex h-11 items-center rounded-xl bg-surface-container px-space-lg text-label-md font-label-md font-semibold text-on-surface-variant hover:bg-surface-container-high">
                        {{ __('admin.geography.cancel') }}
                    </button>
                </div>
            </form>
        @endif

        @if ($countries->isEmpty())
            <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline" aria-hidden="true">public</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.geography.empty_countries') }}</p>
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-surface-variant/60">
                <table class="w-full border-collapse text-start">
                    <thead class="hidden bg-surface-container-low md:table-header-group">
                        <tr class="text-label-md font-label-md text-on-surface-variant">
                            <th scope="col" class="px-space-md py-space-sm text-start font-bold">{{ __('admin.geography.col_country') }}</th>
                            <th scope="col" class="px-space-md py-space-sm text-start font-bold">{{ __('admin.geography.col_code') }}</th>
                            <th scope="col" class="px-space-md py-space-sm text-start font-bold">{{ __('admin.geography.col_cities') }}</th>
                            <th scope="col" class="px-space-md py-space-sm text-start font-bold">{{ __('admin.geography.col_places') }}</th>
                            <th scope="col" class="px-space-md py-space-sm"><span class="sr-only">{{ __('admin.geography.manage_cities') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="block md:table-row-group">
                        @foreach ($countries as $c)
                            <tr wire:key="country-{{ $c->id }}"
                                onclick="if (!event.target.closest('a, button')) this.querySelector('a[data-row-link]').click()"
                                class="group block cursor-pointer border-t border-surface-variant/50 p-space-md transition-colors first:border-t-0 hover:bg-surface-container-low md:table-row md:p-0">
                                <td class="block md:table-cell md:px-space-md md:py-space-sm">
                                    <span class="flex items-center gap-space-sm">
                                        <span class="text-[24px]" aria-hidden="true">{{ $c->flag }}</span>
                                        <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $c->name }}</span>
                                        @can('manage-geography')
                                        <button type="button" wire:click="toggleCountryActive({{ $c->id }})" aria-pressed="{{ $c->is_active ? 'true' : 'false' }}"
                                                title="{{ $c->is_active ? __('admin.geography.deactivate') : __('admin.geography.activate') }}"
                                                aria-label="{{ $c->is_active ? __('admin.geography.deactivate') : __('admin.geography.activate') }}"
                                                class="ms-auto shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container md:ms-0">
                                            <x-admin.pill :tone="$c->is_active ? 'success' : 'neutral'" :icon="$c->is_active ? 'toggle_on' : 'toggle_off'">{{ $c->is_active ? __('admin.geography.active') : __('admin.geography.inactive') }}</x-admin.pill>
                                        </button>
                                        @else
                                        <span
                                                title="{{ $c->is_active ? __('admin.geography.deactivate') : __('admin.geography.activate') }}"
                                                aria-label="{{ $c->is_active ? __('admin.geography.deactivate') : __('admin.geography.activate') }}"
                                                class="ms-auto shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container md:ms-0">
                                            <x-admin.pill :tone="$c->is_active ? 'success' : 'neutral'" :icon="$c->is_active ? 'toggle_on' : 'toggle_off'">{{ $c->is_active ? __('admin.geography.active') : __('admin.geography.inactive') }}</x-admin.pill>
                                        </span>
                                        @endcan
                                    </span>
                                </td>
                                <td class="flex items-center justify-between pt-space-xs text-label-md font-label-md text-on-surface-variant md:table-cell md:px-space-md md:py-space-sm md:pt-space-sm">
                                    <span class="md:hidden">{{ __('admin.geography.col_code') }}</span>
                                    <span class="font-mono" dir="ltr">{{ $c->code }}</span>
                                </td>
                                <td class="flex items-center justify-between pt-space-xs text-body-md font-body-md text-on-surface md:table-cell md:px-space-md md:py-space-sm md:pt-space-sm">
                                    <span class="text-label-md font-label-md text-on-surface-variant md:hidden">{{ __('admin.geography.col_cities') }}</span>
                                    <span class="tabular-nums">{{ $c->cities_count }}</span>
                                </td>
                                <td class="flex items-center justify-between pt-space-xs text-body-md font-body-md text-on-surface md:table-cell md:px-space-md md:py-space-sm md:pt-space-sm">
                                    <span class="text-label-md font-label-md text-on-surface-variant md:hidden">{{ __('admin.geography.col_places') }}</span>
                                    <span class="tabular-nums">{{ $c->venues_count }}</span>
                                </td>
                                <td class="block pt-space-sm md:table-cell md:px-space-md md:py-space-sm md:pt-space-sm md:text-end">
                                    <div class="flex items-center gap-space-sm md:justify-end">
                                        @can('manage-geography')
                                        <button type="button" wire:click="editCountry({{ $c->id }})" title="{{ __('admin.geography.edit') }}"
                                                class="inline-flex shrink-0 items-center justify-center gap-1 rounded-lg bg-surface-container px-3 py-2 text-label-md font-label-md font-semibold text-on-surface hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>{{ __('admin.geography.edit') }}
                                        </button>
                                        @endcan
                                        <a data-row-link href="{{ route('admin.geography.cities', $c) }}" wire:navigate
                                           class="inline-flex flex-1 items-center justify-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 md:flex-none">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_city</span>
                                            {{ __('admin.geography.manage_cities') }}
                                            <span class="material-symbols-outlined text-[18px] transition-transform group-hover:translate-x-0.5 rtl:-scale-x-100 rtl:group-hover:-translate-x-0.5" aria-hidden="true">chevron_right</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.panel>
</div>

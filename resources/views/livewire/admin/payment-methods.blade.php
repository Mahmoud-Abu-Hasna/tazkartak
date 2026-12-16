@php
    $locale = app()->getLocale();
    $inputCls = 'w-full rounded-xl bg-surface-container-lowest px-3 text-body-md font-body-md text-on-surface focus:ring-2 focus:ring-primary-container focus:outline-none';
    $wide = ['instructions_ar', 'instructions_en'];
@endphp
{{--
    Admin Payment Methods. Component: App\Livewire\Admin\PaymentMethods
    View vars : $countries (Country with paymentMethods+pivot), $methods (active PaymentMethod list), $configFields
    Props     : $vat[countryId] (int bps), $config[countryId][methodId][field]
    Actions   : toggleActive, saveVat, togglePaymentMethod, saveConfig (config editor only for ACTIVE is_manual methods)
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.payment_methods.title')" :subtitle="__('admin.payment_methods.subtitle')" icon="payments">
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

    <div class="grid grid-cols-1 gap-space-md xl:grid-cols-2">
        @foreach ($countries as $country)
            <div class="flex flex-col gap-space-md rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" wire:key="country-{{ $country->id }}">
                <div class="flex items-center justify-between gap-space-sm">
                    <div class="flex min-w-0 items-center gap-space-sm">
                        <span class="text-[24px]" aria-hidden="true">{{ $country->flag }}</span>
                        <div class="flex min-w-0 flex-col">
                            <span class="truncate text-title-md font-title-md font-bold text-primary-container">{{ $country->name }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant"><span dir="ltr">{{ $country->currency_code }} · {{ $country->dial_code }}</span></span>
                        </div>
                    </div>
                    @can('manage-payment-methods')
                    <button type="button" wire:click="toggleActive({{ $country->id }})" aria-pressed="{{ $country->is_active ? 'true' : 'false' }}"
                            class="shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                        <x-admin.pill :tone="$country->is_active ? 'success' : 'neutral'" :icon="$country->is_active ? 'toggle_on' : 'toggle_off'">{{ __('admin.payment_methods.active') }}</x-admin.pill>
                    </button>
                    @else
                    <span
                            class="shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                        <x-admin.pill :tone="$country->is_active ? 'success' : 'neutral'" :icon="$country->is_active ? 'toggle_on' : 'toggle_off'">{{ __('admin.payment_methods.active') }}</x-admin.pill>
                    </span>
                    @endcan
                </div>

                {{-- VAT --}}
                <div class="flex items-end gap-space-sm">
                    <div class="flex flex-1 flex-col gap-space-xs">
                        <label for="vat-{{ $country->id }}" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.payment_methods.vat') }}</label>
                        <input id="vat-{{ $country->id }}" type="number" min="0" max="10000" dir="ltr" wire:model="vat.{{ $country->id }}"
                               class="{{ $inputCls }} h-11 bg-surface-container-low text-start @error('vat.'.$country->id) ring-2 ring-error @enderror">
                        @error('vat.'.$country->id) <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>
                    @can('manage-payment-methods')
                    <button type="button" wire:click="saveVat({{ $country->id }})" wire:loading.attr="disabled" wire:target="saveVat({{ $country->id }})"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.payment_methods.save') }}
                    </button>
                    @endcan
                </div>

                {{-- Method toggles --}}
                <div class="flex flex-col gap-space-xs">
                    <span class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.payment_methods.methods') }}</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($methods as $m)
                            @php($active = (bool) $country->paymentMethods->firstWhere('id', $m->id)?->pivot?->is_active)
                            @can('manage-payment-methods')
                            <button type="button" wire:click="togglePaymentMethod({{ $country->id }}, {{ $m->id }})" aria-pressed="{{ $active ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-label-md font-label-md font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container {{ $active ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $active ? 'check_circle' : 'radio_button_unchecked' }}</span>{{ $m->name }}
                                @if ($m->is_manual)<span class="text-label-sm opacity-80">({{ __('admin.payment_methods.manual') }})</span>@endif
                            </button>
                            @else
                            <span
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-label-md font-label-md font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container {{ $active ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $active ? 'check_circle' : 'radio_button_unchecked' }}</span>{{ $m->name }}
                                @if ($m->is_manual)<span class="text-label-sm opacity-80">({{ __('admin.payment_methods.manual') }})</span>@endif
                            </span>
                            @endcan
                        @endforeach
                    </div>
                </div>

                {{-- Per-country details for ACTIVE manual methods --}}
                @foreach ($methods->where('is_manual', true) as $m)
                    @php($active = $country->paymentMethods->firstWhere('id', $m->id)?->pivot?->is_active)
                    @continue(! $active)
                    <div class="flex flex-col gap-space-md rounded-xl border border-dashed border-outline-variant bg-surface-container-low p-space-md" wire:key="cfg-{{ $country->id }}-{{ $m->id }}">
                        <div class="flex items-center gap-space-sm">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container/10 text-primary-container"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $m->code === 'whatsapp' ? 'chat' : 'account_balance' }}</span></span>
                            <span class="text-title-md font-title-md font-bold text-on-surface">{{ __('admin.payment_methods.config_for', ['method' => $m->name]) }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                            @foreach ($configFields as $field)
                                {{-- bank fields only for bank_transfer; whatsapp number only for whatsapp; instructions for both --}}
                                @continue(in_array($field, ['bank_name', 'account_name', 'iban'], true) && $m->code !== 'bank_transfer')
                                @continue($field === 'whatsapp_number' && $m->code !== 'whatsapp')
                                @php($fid = "cfg-{$country->id}-{$m->id}-{$field}")
                                <div class="flex flex-col gap-space-xs {{ in_array($field, ['iban', 'whatsapp_number'], true) ? 'sm:col-span-2' : '' }}">
                                    <label for="{{ $fid }}" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.payment_methods.fields.'.$field) }}</label>
                                    @if (in_array($field, $wide, true))
                                        <textarea id="{{ $fid }}" rows="3" dir="{{ $field === 'instructions_ar' ? 'rtl' : 'ltr' }}" wire:model="config.{{ $country->id }}.{{ $m->id }}.{{ $field }}"
                                                  class="{{ $inputCls }} py-2 @error("config.{$country->id}.{$m->id}.{$field}") ring-2 ring-error @enderror"></textarea>
                                    @else
                                        <input id="{{ $fid }}" type="text" @if (in_array($field, ['iban', 'whatsapp_number'], true)) dir="ltr" @endif wire:model="config.{{ $country->id }}.{{ $m->id }}.{{ $field }}"
                                               class="{{ $inputCls }} h-11 text-start @error("config.{$country->id}.{$m->id}.{$field}") ring-2 ring-error @enderror">
                                    @endif
                                    @error("config.{$country->id}.{$m->id}.{$field}") <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                        @can('manage-payment-methods')
                        <button type="button" wire:click="saveConfig({{ $country->id }}, {{ $m->id }})" wire:loading.attr="disabled" wire:target="saveConfig({{ $country->id }}, {{ $m->id }})"
                                class="inline-flex h-11 items-center gap-1 self-start rounded-xl bg-secondary-container px-space-lg text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary disabled:opacity-60">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.payment_methods.save_config') }}
                        </button>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    </div>
    </x-admin.panel>
</div>

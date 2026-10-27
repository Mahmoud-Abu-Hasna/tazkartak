@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.countries.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.countries.subtitle') }}</p>
    </div>

    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-space-md lg:grid-cols-2">
        @foreach ($countries as $country)
            <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-space-sm">
                        <span class="text-[22px]">{{ $country->flag }}</span>
                        <div class="flex flex-col">
                            <span class="text-title-md font-title-md font-bold text-on-surface">{{ $country->name }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $country->currency_code }} · {{ $country->dial_code }}</span>
                        </div>
                    </div>
                    <button wire:click="toggleActive({{ $country->id }})"
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-label-sm font-label-sm font-bold {{ $country->is_active ? 'bg-surface-container-high text-on-tertiary-fixed-variant' : 'bg-surface-container text-on-surface-variant' }}">
                        <span class="material-symbols-outlined text-[16px]">{{ $country->is_active ? 'toggle_on' : 'toggle_off' }}</span>{{ __('admin.countries.active') }}
                    </button>
                </div>

                <div class="flex items-end gap-space-sm">
                    <div class="flex flex-1 flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.countries.vat') }}</label>
                        <input type="number" min="0" max="10000" wire:model="vat.{{ $country->id }}"
                               class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                    <button wire:click="saveVat({{ $country->id }})" class="h-11 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary">{{ __('admin.countries.save') }}</button>
                </div>

                <div class="flex flex-col gap-space-xs">
                    <span class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.countries.payment_methods') }}</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($methods as $m)
                            @php($active = $country->paymentMethods->firstWhere('id', $m->id)?->pivot?->is_active)
                            <button wire:click="togglePaymentMethod({{ $country->id }}, {{ $m->id }})"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-label-md font-label-md font-semibold transition-colors {{ $active ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                <span class="material-symbols-outlined text-[16px]">{{ $active ? 'check_circle' : 'radio_button_unchecked' }}</span>{{ $m->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

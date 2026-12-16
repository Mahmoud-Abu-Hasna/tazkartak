@php
    $inputCls = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $labelCls = 'mb-1 block text-label-md font-label-md font-semibold text-on-surface-variant';
@endphp
{{--
    Admin Coupons. Component: App\Livewire\Admin\Coupons  (FUNCTIONAL scaffold; frontend-developer to polish)
    View vars : $coupons (paginator of Coupon), $currencies (string[])
    Props     : $showForm, $editingId, $code, $type, $value (percent int | fixed major units), $currency,
                $min_subtotal (major units), $starts_at, $expires_at (datetime-local), $max_redemptions, $is_active
    Actions   : create, edit(id), save, cancel, toggleActive(id).  redeemed_count is display only.
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.coupons.title')" :subtitle="__('admin.coupons.subtitle')" icon="sell">
        @if (session('admin_status'))
            <div class="mb-space-md flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ session('admin_status') }}
            </div>
        @endif

        @unless ($showForm)
            @can('manage-coupons')
            <div class="mb-space-md flex justify-end">
                <button type="button" wire:click="create"
                        class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.coupons.new') }}
                </button>
            </div>
            @endcan
        @endunless

        @if ($showForm)
            @php
                $isFixed = $type === 'fixed';
                $errCls = 'ring-2 ring-error';
            @endphp
            <form wire:submit="save" aria-labelledby="coupon-form-title"
                  class="mb-space-md flex flex-col gap-space-md rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md">
                <div class="flex items-center justify-between gap-space-sm">
                    <h3 id="coupon-form-title" class="flex items-center gap-2 text-title-md font-title-md font-bold text-on-surface">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-container/10 text-primary-container"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $editingId ? 'edit' : 'add' }}</span></span>
                        {{ $editingId ? __('admin.coupons.edit') : __('admin.coupons.new') }}
                    </h3>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-body-md font-body-md font-semibold text-on-surface">
                        <input type="checkbox" wire:model="is_active" class="h-5 w-5 rounded accent-[#00875A] focus:ring-2 focus:ring-primary-container">
                        {{ __('admin.coupons.active') }}
                    </label>
                </div>

                {{-- Discount --}}
                <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="{{ $labelCls }}" for="c-code">{{ __('admin.coupons.code') }}</label>
                        <input id="c-code" type="text" dir="ltr" autocomplete="off" wire:model="code" class="{{ $inputCls }} font-semibold uppercase tracking-wide @error('code') {{ $errCls }} @enderror" @error('code') aria-invalid="true" aria-describedby="c-code-err" @enderror>
                        @error('code') <p id="c-code-err" class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" id="c-type-label" for="c-type">{{ __('admin.coupons.type') }}</label>
                        <x-form.searchable-select id="c-type" aria-labelledby="c-type-label" wire:model.live="type" :searchable="false" :error="$errors->has('type')"
                            :options="[['value' => 'percent', 'label' => __('admin.coupons.type_percent')], ['value' => 'fixed', 'label' => __('admin.coupons.type_fixed')]]" />
                        @error('type') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="c-value">{{ $isFixed ? __('admin.coupons.value_fixed') : __('admin.coupons.value_percent') }}</label>
                        <div class="relative">
                            <input id="c-value" type="text" inputmode="decimal" dir="ltr" wire:model="value" class="{{ $inputCls }} pe-14 text-start @error('value') {{ $errCls }} @enderror" @error('value') aria-invalid="true" aria-describedby="c-value-err" @enderror>
                            <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-label-md font-label-md font-bold text-on-surface-variant" dir="ltr" aria-hidden="true">@if ($isFixed)<span class="material-symbols-outlined text-[18px]">payments</span>@else % @endif</span>
                        </div>
                        @error('value') <p id="c-value-err" class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" id="c-currency-label" for="c-currency">{{ __('admin.coupons.currency') }}@if ($isFixed)<span class="text-error" aria-hidden="true"> *</span>@endif</label>
                        <x-form.searchable-select id="c-currency" aria-labelledby="c-currency-label" wire:model="currency" aria-describedby="c-currency-help" :aria-required="$isFixed ? 'true' : null" :error="$errors->has('currency')"
                            :options="array_merge([['value' => '', 'label' => '—']], collect($currencies)->map(fn ($cur) => ['value' => $cur, 'label' => $cur])->all())" />
                        <p id="c-currency-help" class="mt-1 flex items-start gap-1 text-label-sm text-on-surface-variant"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">info</span>{{ __('admin.coupons.currency_help') }}</p>
                        @error('currency') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Conditions + window --}}
                <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="{{ $labelCls }}" for="c-min">{{ __('admin.coupons.min_subtotal') }}</label>
                        <div class="relative">
                            <input id="c-min" type="text" inputmode="decimal" dir="ltr" wire:model="min_subtotal" class="{{ $inputCls }} pe-14 text-start @error('min_subtotal') {{ $errCls }} @enderror" @error('min_subtotal') aria-invalid="true" aria-describedby="c-min-err" @enderror>
                            <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-on-surface-variant" aria-hidden="true"><span class="material-symbols-outlined text-[18px]">payments</span></span>
                        </div>
                        @error('min_subtotal') <p id="c-min-err" class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="c-max">{{ __('admin.coupons.max_redemptions') }}</label>
                        <div class="relative">
                            <input id="c-max" type="number" min="1" dir="ltr" placeholder="∞" wire:model="max_redemptions" class="{{ $inputCls }} text-start @error('max_redemptions') {{ $errCls }} @enderror" @error('max_redemptions') aria-invalid="true" aria-describedby="c-max-err" @enderror>
                        </div>
                        @error('max_redemptions') <p id="c-max-err" class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="c-start">{{ __('admin.coupons.starts_at') }}</label>
                        <input id="c-start" type="datetime-local" dir="ltr" wire:model="starts_at" class="{{ $inputCls }} text-start @error('starts_at') {{ $errCls }} @enderror">
                        @error('starts_at') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="c-end">{{ __('admin.coupons.expires_at') }}</label>
                        <input id="c-end" type="datetime-local" dir="ltr" wire:model="expires_at" class="{{ $inputCls }} text-start @error('expires_at') {{ $errCls }} @enderror">
                        @error('expires_at') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/60 pt-space-md">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.coupons.save') }}
                    </button>
                    <button type="button" wire:click="cancel"
                            class="inline-flex h-11 items-center rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('admin.coupons.cancel') }}</button>
                </div>
            </form>
        @endif

        @if ($coupons->isEmpty())
            <div class="flex flex-col items-center gap-space-xs rounded-xl border border-dashed border-outline-variant bg-surface-container-low px-space-md py-space-xl text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                    <span class="material-symbols-outlined text-[30px]" aria-hidden="true">sell</span>
                </span>
                <p class="text-title-md font-title-md text-on-surface">{{ __('admin.coupons.empty') }}</p>
                @unless ($showForm)
                    @can('manage-coupons')
                    <button type="button" wire:click="create"
                            class="mt-space-xs inline-flex h-11 items-center gap-1 rounded-xl bg-secondary-container px-space-lg text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.coupons.new') }}
                    </button>
                    @endcan
                @endunless
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
                <table class="w-full min-w-[820px] text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.code') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.type') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.value') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.window') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.redeemed') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.active') }}</th>
                            <th scope="col" class="px-space-md py-3"><span class="sr-only">{{ __('admin.coupons.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant/50">
                        @foreach ($coupons as $coupon)
                            <tr wire:key="coupon-{{ $coupon->id }}" class="hover:bg-surface-container-low/50 {{ $coupon->is_active ? '' : 'text-on-surface-variant' }}">
                                <td class="px-space-md py-3"><span class="inline-block rounded-lg bg-surface-container px-2 py-1 font-bold tracking-wide text-on-surface" dir="ltr">{{ $coupon->code }}</span></td>
                                <td class="px-space-md py-3">{{ __('admin.coupons.type_'.$coupon->type) }}</td>
                                <td class="px-space-md py-3">
                                    <span class="block font-semibold" dir="ltr">{{ $coupon->type === 'percent' ? $coupon->value.'%' : \App\Support\Money::of((int) $coupon->value, $coupon->currency)->format() }}</span>
                                    @if ($coupon->min_subtotal_minor && $coupon->currency)
                                        <span class="block text-label-sm text-on-surface-variant">{{ __('admin.coupons.min_short') }} <span dir="ltr">{{ \App\Support\Money::of((int) $coupon->min_subtotal_minor, $coupon->currency)->format() }}</span></span>
                                    @endif
                                </td>
                                <td class="px-space-md py-3 text-label-md">
                                    <span class="inline-flex items-center gap-1" dir="ltr">{{ $coupon->starts_at?->format('Y-m-d H:i') ?? '—' }} <span class="material-symbols-outlined text-[14px] rtl:-scale-x-100" aria-hidden="true">arrow_right_alt</span> {{ $coupon->expires_at?->format('Y-m-d H:i') ?? '—' }}</span>
                                </td>
                                <td class="px-space-md py-3 font-semibold" dir="ltr">{{ $coupon->redeemed_count }} / {{ $coupon->max_redemptions ?? '∞' }}</td>
                                <td class="px-space-md py-3">
                                    @can('manage-coupons')
                                    <button type="button" wire:click="toggleActive({{ $coupon->id }})" wire:loading.attr="disabled" wire:target="toggleActive({{ $coupon->id }})" aria-pressed="{{ $coupon->is_active ? 'true' : 'false' }}"
                                            class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container disabled:opacity-60">
                                        <x-admin.pill :tone="$coupon->is_active ? 'success' : 'neutral'" :icon="$coupon->is_active ? 'toggle_on' : 'toggle_off'">{{ $coupon->is_active ? __('admin.coupons.on') : __('admin.coupons.off') }}</x-admin.pill>
                                    </button>
                                    @else
                                    <span
                                            class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container disabled:opacity-60">
                                        <x-admin.pill :tone="$coupon->is_active ? 'success' : 'neutral'" :icon="$coupon->is_active ? 'toggle_on' : 'toggle_off'">{{ $coupon->is_active ? __('admin.coupons.on') : __('admin.coupons.off') }}</x-admin.pill>
                                    </span>
                                    @endcan
                                </td>
                                <td class="px-space-md py-3 text-end">
                                    @can('manage-coupons')
                                    <button type="button" wire:click="edit({{ $coupon->id }})"
                                            class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>{{ __('admin.coupons.edit') }}
                                    </button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-space-md">{{ $coupons->links() }}</div>
        @endif
    </x-admin.panel>
</div>

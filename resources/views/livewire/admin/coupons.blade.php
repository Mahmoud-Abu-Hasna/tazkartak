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
                <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
            </div>
        @endif

        <div class="mb-space-md flex justify-end">
            <button type="button" wire:click="create"
                    class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary focus:outline-none focus:ring-2 focus:ring-primary-container">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.coupons.new') }}
            </button>
        </div>

        @if ($showForm)
            <form wire:submit="save" class="mb-space-md grid grid-cols-1 gap-space-sm rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="{{ $labelCls }}" for="c-code">{{ __('admin.coupons.code') }}</label>
                    <input id="c-code" type="text" dir="ltr" wire:model="code" class="{{ $inputCls }} uppercase">
                    @error('code') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-type">{{ __('admin.coupons.type') }}</label>
                    <select id="c-type" wire:model.live="type" class="{{ $inputCls }}">
                        <option value="percent">{{ __('admin.coupons.type_percent') }}</option>
                        <option value="fixed">{{ __('admin.coupons.type_fixed') }}</option>
                    </select>
                    @error('type') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-value">{{ $type === 'percent' ? __('admin.coupons.value_percent') : __('admin.coupons.value_fixed') }}</label>
                    <input id="c-value" type="text" inputmode="decimal" dir="ltr" wire:model="value" class="{{ $inputCls }}">
                    @error('value') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-currency">{{ __('admin.coupons.currency') }}</label>
                    <select id="c-currency" wire:model="currency" class="{{ $inputCls }}">
                        <option value="">—</option>
                        @foreach ($currencies as $cur)
                            <option value="{{ $cur }}">{{ $cur }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-label-sm text-on-surface-variant">{{ __('admin.coupons.currency_help') }}</p>
                    @error('currency') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-min">{{ __('admin.coupons.min_subtotal') }}</label>
                    <input id="c-min" type="text" inputmode="decimal" dir="ltr" wire:model="min_subtotal" class="{{ $inputCls }}">
                    @error('min_subtotal') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-max">{{ __('admin.coupons.max_redemptions') }}</label>
                    <input id="c-max" type="number" min="1" dir="ltr" wire:model="max_redemptions" class="{{ $inputCls }}">
                    @error('max_redemptions') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-start">{{ __('admin.coupons.starts_at') }}</label>
                    <input id="c-start" type="datetime-local" dir="ltr" wire:model="starts_at" class="{{ $inputCls }}">
                    @error('starts_at') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelCls }}" for="c-end">{{ __('admin.coupons.expires_at') }}</label>
                    <input id="c-end" type="datetime-local" dir="ltr" wire:model="expires_at" class="{{ $inputCls }}">
                    @error('expires_at') <p class="mt-1 text-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-body-md font-body-md text-on-surface">
                        <input type="checkbox" wire:model="is_active" class="h-5 w-5 rounded"> {{ __('admin.coupons.active') }}
                    </label>
                </div>
                <div class="flex items-center gap-space-sm sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="inline-flex h-11 items-center rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary">{{ __('admin.coupons.save') }}</button>
                    <button type="button" wire:click="cancel" class="inline-flex h-11 items-center rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface">{{ __('admin.coupons.cancel') }}</button>
                </div>
            </form>
        @endif

        @if ($coupons->isEmpty())
            <p class="p-space-lg text-center text-body-md text-on-surface-variant">{{ __('admin.coupons.empty') }}</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
                <table class="w-full text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                        <tr>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.code') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.type') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.value') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.window') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.redeemed') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.coupons.active') }}</th>
                            <th class="px-space-md py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant/50">
                        @foreach ($coupons as $coupon)
                            <tr wire:key="coupon-{{ $coupon->id }}" class="hover:bg-surface-container-low/50">
                                <td class="px-space-md py-3 font-semibold" dir="ltr">{{ $coupon->code }}</td>
                                <td class="px-space-md py-3">{{ __('admin.coupons.type_'.$coupon->type) }}</td>
                                <td class="px-space-md py-3" dir="ltr">
                                    {{ $coupon->type === 'percent' ? $coupon->value.'%' : \App\Support\Money::of((int) $coupon->value, $coupon->currency)->format() }}
                                    @if ($coupon->min_subtotal_minor && $coupon->currency)
                                        <span class="block text-label-sm text-on-surface-variant">{{ __('admin.coupons.min_short') }} {{ \App\Support\Money::of((int) $coupon->min_subtotal_minor, $coupon->currency)->format() }}</span>
                                    @endif
                                </td>
                                <td class="px-space-md py-3 text-label-md" dir="ltr">
                                    {{ $coupon->starts_at?->format('Y-m-d H:i') ?? '—' }} → {{ $coupon->expires_at?->format('Y-m-d H:i') ?? '—' }}
                                </td>
                                <td class="px-space-md py-3" dir="ltr">{{ $coupon->redeemed_count }} / {{ $coupon->max_redemptions ?? '∞' }}</td>
                                <td class="px-space-md py-3">
                                    <button type="button" wire:click="toggleActive({{ $coupon->id }})" aria-pressed="{{ $coupon->is_active ? 'true' : 'false' }}">
                                        <x-admin.pill :tone="$coupon->is_active ? 'success' : 'neutral'" :icon="$coupon->is_active ? 'toggle_on' : 'toggle_off'">{{ $coupon->is_active ? __('admin.coupons.on') : __('admin.coupons.off') }}</x-admin.pill>
                                    </button>
                                </td>
                                <td class="px-space-md py-3 text-end">
                                    <button type="button" wire:click="edit({{ $coupon->id }})" class="text-label-md font-label-md font-semibold text-secondary-container hover:underline">{{ __('admin.coupons.edit') }}</button>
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

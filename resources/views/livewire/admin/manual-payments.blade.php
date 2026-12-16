@php($locale = app()->getLocale())
{{--
    Admin manual-payment confirmation queue. Component: App\Livewire\Admin\ManualPayments
    View vars : $payments (pending_review; with order.buyer, order.items.listing.event)
    Props     : $notes[paymentId]; Actions: confirm(id), reject(id); Proof: route('payments.proof', $payment)
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.manual_payments.title')" :subtitle="__('admin.manual_payments.subtitle')" icon="price_check">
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

        @forelse ($payments as $payment)
            @php($order = $payment->order)
            @php($item = $order->items->first())
            <div class="flex flex-col gap-space-md rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" wire:key="payment-{{ $payment->id }}">
                <div class="flex flex-col gap-space-sm sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-space-xs">
                            <x-admin.pill tone="warn" icon="schedule">{{ __('admin.manual_payments.order') }}</x-admin.pill>
                            <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                        </div>
                        <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $item?->listing?->event?->matchTitle }}</span>
                    </div>
                    <div class="flex flex-col sm:items-end">
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.manual_payments.amount') }}</span>
                        <span class="text-title-md font-title-md font-bold text-secondary-container">{{ $payment->amount()->format($locale) }}</span>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-sm text-body-md font-body-md sm:grid-cols-2 lg:grid-cols-4">
                    <div class="flex min-w-0 flex-col"><dt class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.manual_payments.buyer') }}</dt><dd class="truncate font-semibold text-on-surface">{{ $order->buyer?->name }}</dd><dd class="truncate text-label-sm font-label-sm text-on-surface-variant" dir="ltr">{{ $order->buyer?->email }}</dd></div>
                    <div class="flex flex-col"><dt class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.manual_payments.method') }}</dt><dd class="font-semibold text-on-surface"><span dir="ltr">{{ $order->payment_method_code }}</span></dd><dd class="text-label-sm font-label-sm text-on-surface-variant" dir="ltr">{{ $payment->gateway }}</dd></div>
                    <div class="flex flex-col"><dt class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.manual_payments.submitted') }}</dt><dd class="font-semibold text-on-surface">{{ $payment->created_at?->locale($locale)->isoFormat('D MMM YYYY h:mm A') }}</dd></div>
                    <div class="flex flex-col gap-1"><dt class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.manual_payments.proof') }}</dt>
                        <dd>
                            @if ($payment->proof_path)
                                <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-3 py-1.5 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt</span>{{ __('admin.manual_payments.view_proof') }}
                                </a>
                            @else
                                <x-admin.pill tone="neutral" icon="image_not_supported">{{ __('admin.manual_payments.no_proof') }}</x-admin.pill>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-col gap-space-sm lg:flex-row lg:items-end">
                    @can('manage-manual-payments')
                    <label class="flex min-w-0 flex-1 flex-col gap-space-xs">
                        <span class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.manual_payments.note') }}</span>
                        <input type="text" wire:model="notes.{{ $payment->id }}" placeholder="{{ __('admin.manual_payments.note_placeholder') }}"
                               class="h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </label>
                    <div class="flex flex-wrap items-center gap-space-xs">
                        <button type="button" wire:click="confirm({{ $payment->id }})" wire:loading.attr="disabled" wire:target="confirm({{ $payment->id }}),reject({{ $payment->id }})"
                                class="inline-flex h-11 flex-1 items-center justify-center gap-1 rounded-xl bg-on-tertiary-container px-space-md text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110 disabled:opacity-60 sm:flex-none">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ __('admin.manual_payments.confirm') }}
                        </button>
                        <button type="button" wire:click="reject({{ $payment->id }})" wire:loading.attr="disabled" wire:target="confirm({{ $payment->id }}),reject({{ $payment->id }})"
                                class="inline-flex h-11 flex-1 items-center justify-center gap-1 rounded-xl bg-error-container px-space-md text-label-md font-label-md font-bold text-on-error-container hover:brightness-105 disabled:opacity-60 sm:flex-none">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cancel</span>{{ __('admin.manual_payments.reject') }}
                        </button>
                    </div>
                    @endcan
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center gap-space-sm rounded-xl border border-surface-variant/60 p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">task_alt</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.manual_payments.empty') }}</p>
            </div>
        @endforelse
    </div>
    </x-admin.panel>
</div>

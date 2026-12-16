@php($locale = app()->getLocale())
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

    <x-admin.panel :title="__('admin.refunds.title')" :subtitle="__('admin.refunds.subtitle')" icon="currency_exchange">
    <x-admin.hint class="mb-space-md">{{ __('admin.refunds.hint') }}</x-admin.hint>
    @if ($refunds->isEmpty())
        <div class="flex flex-col items-center gap-space-sm rounded-xl border border-dashed border-surface-variant p-space-xl text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-tertiary-fixed/30 text-on-tertiary-fixed-variant" aria-hidden="true">
                <span class="material-symbols-outlined text-[32px]">verified_user</span>
            </span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.refunds.empty') }}</p>
        </div>
    @else
    <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
        <table class="w-full text-start text-body-md font-body-md">
            <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                <tr>
                    <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.refunds.buyer') }}</th>
                    <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.refunds.reason') }}</th>
                    <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.refunds.created') }}</th>
                    <th class="px-space-md py-3 text-end font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-surface-variant/50">
            @foreach ($refunds as $refund)
                @php($reasonCode = $refund->meta['reason'] ?? null)
                @php($reasonKey = 'admin.refunds.reasons.'.$reasonCode)
                @php($reasonText = $reasonCode ? (\Illuminate\Support\Facades\Lang::has($reasonKey) ? __($reasonKey) : $reasonCode) : '—')
                @php($reasonTone = $reasonCode === 'event_cancelled' ? 'error' : ($reasonCode === 'duplicate_payment' ? 'info' : 'warn'))
                <tr class="align-top hover:bg-surface-container-low/50" wire:key="refund-{{ $refund->id }}">
                    <td class="px-space-md py-3">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-semibold text-on-surface">{{ $refund->user?->name }}</span>
                            <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $refund->order?->order_number }}</span>
                        </div>
                    </td>
                    <td class="px-space-md py-3">
                        <div class="flex flex-wrap items-center gap-1">
                            <x-admin.pill :tone="$reasonTone">{{ $reasonText }}</x-admin.pill>
                            @if (! empty($refund->meta['manual']))
                                <x-admin.pill tone="neutral" icon="account_balance" title="{{ __('admin.refunds.manual_help') }}">{{ __('admin.refunds.manual') }}</x-admin.pill>
                            @endif
                        </div>
                    </td>
                    <td class="px-space-md py-3 text-label-sm font-label-sm text-on-surface-variant">{{ $refund->created_at?->isoFormat('D MMM YYYY HH:mm') }}</td>
                    <td class="px-space-md py-3">
                        <div class="flex flex-col items-end gap-space-xs">
                            <span class="text-title-md font-title-md font-bold text-on-surface">{{ $refund->amount()->format($locale) }}</span>
                            @can('manage-refunds')
                            <button wire:click="markRefunded({{ $refund->id }})" wire:loading.attr="disabled" wire:target="markRefunded({{ $refund->id }})" title="{{ __('admin.refunds.mark_refunded_help') }}" aria-describedby="refund-note-{{ $refund->id }}" class="inline-flex items-center gap-1 rounded-lg bg-on-tertiary-container px-3 py-2 text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-on-tertiary-container/40 disabled:opacity-60">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">price_check</span>{{ __('admin.refunds.mark_refunded') }}
                            </button>
                            <span id="refund-note-{{ $refund->id }}" class="max-w-48 text-end text-label-sm font-label-sm text-outline">{{ __('admin.refunds.confirm_prompt') }}</span>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
    @if ($refunds->hasPages())
        <div class="mt-space-md">{{ $refunds->links() }}</div>
    @endif
    </x-admin.panel>
</div>

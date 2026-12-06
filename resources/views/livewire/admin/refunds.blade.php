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
    <div class="flex flex-col gap-space-md">
    @forelse ($refunds as $refund)
        @php($reasonCode = $refund->meta['reason'] ?? null)
        @php($reasonKey = 'admin.refunds.reasons.'.$reasonCode)
        @php($reasonText = $reasonCode ? (\Illuminate\Support\Facades\Lang::has($reasonKey) ? __($reasonKey) : $reasonCode) : '—')
        <div class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" wire:key="refund-{{ $refund->id }}">
            <div class="flex flex-col gap-space-sm lg:flex-row lg:items-start lg:justify-between">
                <div class="flex flex-col gap-1">
                    <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $refund->order?->order_number }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.refunds.buyer') }}: {{ $refund->user?->name }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.refunds.reason') }}: {{ $reasonText }}</span>
                    <span class="text-label-sm font-label-sm text-outline">{{ __('admin.refunds.created') }}: {{ $refund->created_at?->isoFormat('D MMM YYYY HH:mm') }}</span>
                </div>
                <div class="flex flex-col items-start gap-space-xs lg:items-end">
                    <span class="text-title-md font-title-md font-bold text-on-surface">{{ $refund->amount()->format($locale) }}</span>
                    <button wire:click="markRefunded({{ $refund->id }})" wire:loading.attr="disabled" title="{{ __('admin.refunds.mark_refunded_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                        <span class="material-symbols-outlined text-[18px]">price_check</span>{{ __('admin.refunds.mark_refunded') }}
                    </button>
                </div>
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">verified_user</span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.refunds.empty') }}</p>
        </div>
    @endforelse
    </div>
    @if ($refunds->hasPages())
        <div class="mt-space-md">{{ $refunds->links() }}</div>
    @endif
    </x-admin.panel>
</div>

@php
    $locale = app()->getLocale();
    $pill = [
        'paid' => 'info',
        'attended' => 'warn',
        'released' => 'success',
        'disputed' => 'error',
        'refunded' => 'error',
    ];
    $txTone = [
        'escrow_hold' => 'text-on-tertiary-fixed-variant', 'payout' => 'text-primary-container',
        'fee' => 'text-on-surface-variant', 'penalty' => 'text-error', 'refund' => 'text-secondary',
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

    <x-admin.panel :title="__('admin.orders.title')" :subtitle="__('admin.orders.subtitle')" icon="receipt_long">
    <x-admin.hint class="mb-space-md">{{ __('admin.orders.hint') }}</x-admin.hint>
    <x-admin.filter-bar :countries="$countries" :cities="$cities" :venues="$venues">
        <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="statusFilter" :aria-label="__('admin.filters.all_statuses')" :searchable="false"
            :placeholder="__('admin.filters.all_statuses')"
            :options="array_merge([['value' => '', 'label' => __('admin.filters.all_statuses')]], array_map(fn ($s) => ['value' => $s, 'label' => __('dashboard.status.'.$s)], ['paid', 'attended', 'released', 'disputed', 'refunded']), [['value' => 'releasable', 'label' => __('admin.orders.filter_releasable')]])" />
    </x-admin.filter-bar>
    <div class="flex flex-col gap-space-md">
    @forelse ($orders as $order)
        @php
            $hold = $order->transactions->firstWhere('type', 'escrow_hold');
            $releasable = $order->status === 'attended' && $hold && $hold->available_at && ! $hold->available_at->isFuture();
        @endphp
        <div class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md">
            <div class="flex flex-col gap-space-sm lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-space-xs">
                        <x-admin.pill :tone="$pill[$order->status] ?? 'neutral'">{{ __('dashboard.status.'.$order->status) }}</x-admin.pill>
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                    </div>
                    <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $order->items->first()?->listing?->event?->matchTitle }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.orders.buyer') }}: {{ $order->buyer?->name }} · {{ $order->total()->format($locale) }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-space-xs">
                    @if ($order->status === 'paid')
                        @can('manage-orders')
                        <button wire:click="confirmAttendance({{ $order->id }})" title="{{ __('admin.orders.confirm_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                            <span class="material-symbols-outlined text-[18px]">how_to_reg</span>{{ __('admin.orders.confirm_attendance') }}
                        </button>
                        @endcan
                    @endif
                    @if ($order->status === 'attended')
                        @can('manage-orders')
                        <button wire:click="releasePayout({{ $order->id }})" title="{{ __('admin.orders.release_help') }}" @disabled(! $releasable)
                                class="inline-flex items-center gap-1 rounded-lg bg-on-tertiary-container px-3 py-2 text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110 disabled:opacity-50">
                            <span class="material-symbols-outlined text-[18px]">payments</span>{{ __('admin.orders.release_payout') }}
                        </button>
                        @endcan
                        <span class="text-label-sm font-label-sm {{ $releasable ? 'text-on-tertiary-fixed-variant' : 'text-outline' }}">
                            {{ $releasable ? __('admin.orders.payout_available') : __('admin.orders.payout_window', ['date' => $hold?->available_at?->locale($locale)->isoFormat('D MMM, h:mm A')]) }}
                        </span>
                    @endif
                    @if (in_array($order->status, ['paid', 'attended'], true))
                        @can('manage-orders')
                        <button wire:click="flagDoubleUse({{ $order->id }})" title="{{ __('admin.orders.flag_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-error-container px-3 py-2 text-label-md font-label-md font-bold text-on-error-container hover:brightness-105">
                            <span class="material-symbols-outlined text-[18px]">gavel</span>{{ __('admin.orders.flag_double_use') }}
                        </button>
                        @endcan
                    @endif
                </div>
            </div>

            {{-- Ledger --}}
            @if ($order->transactions->isNotEmpty())
                <div class="mt-space-sm border-t border-surface-variant/50 pt-space-sm">
                    <div class="flex flex-wrap items-baseline gap-x-space-sm">
                        <span class="text-label-sm font-label-sm font-bold text-outline">{{ __('admin.orders.ledger') }}</span>
                        <span class="text-label-sm font-label-sm font-normal text-on-surface-variant">{{ __('admin.orders.ledger_help') }}</span>
                    </div>
                    <div class="mt-1 flex flex-wrap gap-x-space-md gap-y-1">
                        @foreach ($order->transactions as $tx)
                            <span class="inline-flex items-center gap-1 text-label-md font-label-md {{ $txTone[$tx->type] ?? 'text-on-surface-variant' }}">
                                <span class="material-symbols-outlined text-[14px]">circle</span>
                                {{ __('admin.tx.'.$tx->type) }}: {{ $tx->amount()->format($locale) }}
                                <span class="text-outline">({{ $tx->status }})</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">receipt_long</span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.orders.empty') }}</p>
        </div>
    @endforelse
    </div>
    @if ($orders->hasPages())
        <div class="mt-space-md">{{ $orders->links() }}</div>
    @endif
    </x-admin.panel>
</div>

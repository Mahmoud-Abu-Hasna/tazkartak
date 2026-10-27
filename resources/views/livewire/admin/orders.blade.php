@php
    $locale = app()->getLocale();
    $pill = [
        'paid' => 'bg-surface-container-high text-on-tertiary-fixed-variant',
        'attended' => 'bg-secondary-fixed text-on-secondary-fixed',
        'released' => 'bg-primary-container text-on-primary',
        'disputed' => 'bg-error-container text-on-error-container',
        'refunded' => 'bg-surface-container-high text-on-surface-variant',
    ];
    $txTone = [
        'escrow_hold' => 'text-on-tertiary-fixed-variant', 'payout' => 'text-primary-container',
        'fee' => 'text-on-surface-variant', 'penalty' => 'text-error', 'refund' => 'text-secondary',
    ];
@endphp
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.orders.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.orders.subtitle') }}</p>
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

    @forelse ($orders as $order)
        @php
            $hold = $order->transactions->firstWhere('type', 'escrow_hold');
            $releasable = $order->status === 'attended' && $hold && $hold->available_at && ! $hold->available_at->isFuture();
        @endphp
        <div class="rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-sm">
            <div class="flex flex-col gap-space-sm lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-space-xs">
                        <span class="rounded-full px-2.5 py-0.5 text-label-md font-label-md {{ $pill[$order->status] ?? '' }}">{{ __('dashboard.status.'.$order->status) }}</span>
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                    </div>
                    <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $order->items->first()?->listing?->event?->matchTitle }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.orders.buyer') }}: {{ $order->buyer?->name }} · {{ $order->total()->format($locale) }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-space-xs">
                    @if ($order->status === 'paid')
                        <button wire:click="confirmAttendance({{ $order->id }})" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                            <span class="material-symbols-outlined text-[18px]">how_to_reg</span>{{ __('admin.orders.confirm_attendance') }}
                        </button>
                    @endif
                    @if ($order->status === 'attended')
                        <button wire:click="releasePayout({{ $order->id }})" @disabled(! $releasable)
                                class="inline-flex items-center gap-1 rounded-lg bg-on-tertiary-container px-3 py-2 text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110 disabled:opacity-50">
                            <span class="material-symbols-outlined text-[18px]">payments</span>{{ __('admin.orders.release_payout') }}
                        </button>
                        <span class="text-label-sm font-label-sm {{ $releasable ? 'text-on-tertiary-fixed-variant' : 'text-outline' }}">
                            {{ $releasable ? __('admin.orders.payout_available') : __('admin.orders.payout_window', ['date' => $hold?->available_at?->locale($locale)->isoFormat('D MMM, h:mm A')]) }}
                        </span>
                    @endif
                    @if (in_array($order->status, ['paid', 'attended'], true))
                        <button wire:click="flagDoubleUse({{ $order->id }})" class="inline-flex items-center gap-1 rounded-lg bg-error-container px-3 py-2 text-label-md font-label-md font-bold text-on-error-container hover:brightness-105">
                            <span class="material-symbols-outlined text-[18px]">gavel</span>{{ __('admin.orders.flag_double_use') }}
                        </button>
                    @endif
                </div>
            </div>

            {{-- Ledger --}}
            @if ($order->transactions->isNotEmpty())
                <div class="mt-space-sm border-t border-surface-variant/50 pt-space-sm">
                    <span class="text-label-sm font-label-sm font-bold text-outline">{{ __('admin.orders.ledger') }}</span>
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
        <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">receipt_long</span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.orders.empty') }}</p>
        </div>
    @endforelse
</div>

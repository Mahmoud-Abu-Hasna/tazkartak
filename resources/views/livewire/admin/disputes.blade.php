@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.disputes.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.disputes.subtitle') }}</p>
    </div>

    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    @forelse ($orders as $order)
        @php($penalty = $order->transactions->firstWhere('type', 'penalty'))
        <div class="rounded-2xl border border-error/30 bg-surface-container-lowest p-space-lg shadow-sm">
            <div class="flex flex-col gap-space-sm lg:flex-row lg:items-start lg:justify-between">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-space-xs">
                        <span class="inline-flex items-center gap-1 rounded-full bg-error-container px-2.5 py-0.5 text-label-md font-label-md font-bold text-on-error-container">
                            <span class="material-symbols-outlined text-[14px]">gavel</span>{{ __('dashboard.status.disputed') }}
                        </span>
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                    </div>
                    <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $order->items->first()?->listing?->event?->matchTitle }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.disputes.seller') }}: {{ $order->items->first()?->seller?->name }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.disputes.reason') }}: {{ $penalty?->meta['reason'] ?? '—' }}</span>
                </div>

                <div class="flex flex-col items-start gap-space-xs lg:items-end">
                    <div class="flex items-baseline gap-space-md">
                        <span class="text-label-sm font-label-sm text-outline">{{ __('admin.disputes.ticket_value') }}: {{ $order->subtotal()->format($locale) }}</span>
                        <span class="text-title-md font-title-md font-bold text-error">{{ __('admin.disputes.penalty') }}: {{ $penalty?->amount()->format($locale) }}</span>
                    </div>
                    @if ($penalty && $penalty->status === 'pending')
                        <button wire:click="markCollected({{ $order->id }})" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                            <span class="material-symbols-outlined text-[18px]">request_quote</span>{{ __('admin.disputes.mark_collected') }}
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1 text-label-md font-label-md font-bold text-on-tertiary-fixed-variant">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ __('admin.disputes.collected') }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">verified_user</span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.disputes.empty') }}</p>
        </div>
    @endforelse
</div>

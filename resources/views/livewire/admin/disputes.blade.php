@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    <x-admin.panel :title="__('admin.disputes.title')" :subtitle="__('admin.disputes.subtitle')" icon="gavel">
    <x-admin.hint class="mb-space-md">{{ __('admin.disputes.hint') }}</x-admin.hint>
    <x-admin.filter-bar :countries="$countries" :cities="$cities" :venues="$venues">
        <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="reasonFilter" :aria-label="__('admin.filters.all_reasons')" :searchable="false"
            :placeholder="__('admin.filters.all_reasons')"
            :options="array_merge([['value' => '', 'label' => __('admin.filters.all_reasons')]], array_map(fn ($r) => ['value' => $r, 'label' => __('admin.disputes.reasons.'.$r)], ['double_use', 'unfulfilled_listing']))" />
        <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="penaltyState" :aria-label="__('admin.filters.all_states')" :searchable="false"
            :placeholder="__('admin.filters.all_states')"
            :options="[['value' => '', 'label' => __('admin.filters.all_states')], ['value' => 'pending', 'label' => __('admin.disputes.state_pending')], ['value' => 'collected', 'label' => __('admin.disputes.collected')]]" />
    </x-admin.filter-bar>
    <div class="flex flex-col gap-space-md">
    @forelse ($orders as $order)
        @php($penalty = $order->transactions->firstWhere('type', 'penalty'))
        @php($reasonCode = $penalty?->meta['reason'] ?? null)
        @php($reasonKey = 'admin.disputes.reasons.'.$reasonCode)
        @php($reasonText = $reasonCode ? (\Illuminate\Support\Facades\Lang::has($reasonKey) ? __($reasonKey) : $reasonCode) : '—')
        @php($isDisputed = $order->status === 'disputed')
        <div class="rounded-xl border {{ $isDisputed ? 'border-error/30' : 'border-secondary-container/40' }} bg-surface-container-lowest p-space-md">
            <div class="flex flex-col gap-space-sm lg:flex-row lg:items-start lg:justify-between">
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-space-xs">
                        @if ($order->status === 'disputed')
                            <x-admin.pill tone="error" icon="gavel">{{ __('dashboard.status.disputed') }}</x-admin.pill>
                        @endif
                        @if ($order->hasOpenIssue())
                            <x-admin.pill tone="warn" icon="flag">{{ __('admin.disputes.reported_badge') }}</x-admin.pill>
                        @endif
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                    </div>
                    <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $order->items->first()?->listing?->event?->matchTitle }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.disputes.seller') }}: {{ $order->items->first()?->seller?->name }}</span>
                    @if ($penalty)
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.disputes.reason') }}: {{ $reasonText }}</span>
                    @endif
                    @if ($order->issue_reported_at)
                        <div class="mt-space-xs flex flex-col gap-1 rounded-lg bg-secondary-fixed/40 p-space-sm">
                            <span class="flex items-center gap-1 text-label-sm font-label-sm text-on-secondary-fixed"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">schedule</span>{{ __('admin.disputes.reported_at') }}: <span dir="ltr">{{ $order->issue_reported_at->locale($locale)->isoFormat('D MMM YYYY HH:mm') }}</span></span>
                            @if ($order->issue_note)
                                <p class="break-words text-label-md font-label-md text-on-surface"><span class="font-bold text-on-secondary-fixed">{{ __('admin.disputes.reported_note') }}:</span> {{ $order->issue_note }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex flex-col items-start gap-space-xs lg:items-end">
                    <div class="flex flex-wrap items-baseline gap-space-md">
                        <span class="text-label-sm font-label-sm text-outline">{{ __('admin.disputes.ticket_value') }}: {{ $order->subtotal()->format($locale) }}</span>
                        @if ($penalty)
                        <span class="text-title-md font-title-md font-bold text-error">{{ __('admin.disputes.penalty') }}: {{ $penalty?->amount()->format($locale) }}</span>
                        @endif
                    </div>
                    @if ($order->hasOpenIssue())
                        @can('manage-disputes')
                        <button wire:click="resolveIssue({{ $order->id }})" title="{{ __('admin.disputes.reported_resolve_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-3 py-2 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span>{{ __('admin.disputes.reported_resolve') }}
                        </button>
                        @endcan
                    @endif
                    @if (! $penalty)
                        {{-- reported only: no penalty yet --}}
                    @elseif ($penalty->status === 'pending')
                        @can('manage-disputes')
                        <button wire:click="markCollected({{ $order->id }})" title="{{ __('admin.disputes.mark_collected_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-3 py-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                            <span class="material-symbols-outlined text-[18px]">request_quote</span>{{ __('admin.disputes.mark_collected') }}
                        </button>
                        @endcan
                    @else
                        <span class="inline-flex items-center gap-1 text-label-md font-label-md font-bold text-on-tertiary-fixed-variant">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ __('admin.disputes.collected') }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">verified_user</span>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.disputes.empty') }}</p>
        </div>
    @endforelse
    </div>
    @if ($orders->hasPages())
        <div class="mt-space-md">{{ $orders->links() }}</div>
    @endif
    </x-admin.panel>
</div>

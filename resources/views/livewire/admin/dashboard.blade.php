@php
    $cards = [
        ['fact_check', 'pending_listings', $pendingListings, 'bg-secondary-fixed text-on-secondary-fixed'],
        ['account_balance_wallet', 'held_escrow', $heldEscrow, 'bg-surface-container-high text-on-tertiary-fixed-variant'],
        ['gavel', 'open_disputes', $openDisputes, 'bg-error-container text-on-error-container'],
        ['receipt_long', 'orders', $orders, 'bg-primary-container/10 text-primary-container'],
    ];
@endphp
<div class="flex flex-col gap-space-lg">
    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$icon, $key, $value, $accent])
            <div class="flex items-center justify-between rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex flex-col">
                    <span class="text-label-md font-label-md text-on-surface-variant">{{ __("admin.dashboard.$key") }}</span>
                    <span class="mt-1 text-headline-lg font-headline-lg font-bold text-on-surface">{{ $value }}</span>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl {{ $accent }}">
                    <span class="material-symbols-outlined text-[26px]">{{ $icon }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-space-sm">
        @if (Route::has('admin.listings'))
            <a href="{{ route('admin.listings') }}" wire:navigate class="flex items-center gap-space-xs rounded-xl bg-primary-container px-space-lg py-3 text-title-md font-title-md text-on-primary transition-colors hover:bg-primary">
                <span class="material-symbols-outlined text-[20px]">fact_check</span>{{ __('admin.nav_listings') }}
            </a>
        @endif
        @if (Route::has('admin.orders'))
            <a href="{{ route('admin.orders') }}" wire:navigate class="flex items-center gap-space-xs rounded-xl bg-surface-container px-space-lg py-3 text-title-md font-title-md text-primary transition-colors hover:bg-surface-container-high">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>{{ __('admin.nav_orders') }}
            </a>
        @endif
    </div>
</div>

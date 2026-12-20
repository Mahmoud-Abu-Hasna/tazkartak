@php
    $locale = app()->getLocale();
    $orderStatus = [
        'pending' => 'bg-secondary-fixed text-on-secondary-fixed',
        'paid' => 'bg-surface-container-high text-on-tertiary-fixed-variant',
        'attended' => 'bg-surface-container-high text-on-tertiary-fixed-variant',
        'released' => 'bg-primary-container text-on-primary',
        'cancelled' => 'bg-error-container text-on-error-container',
        'refunded' => 'bg-surface-container-high text-on-surface-variant',
        'disputed' => 'bg-error-container text-on-error-container',
    ];
    $earningStatus = [
        'held' => ['bg-secondary-fixed text-on-secondary-fixed', 'lock_clock'],
        'releasable' => ['bg-primary-fixed text-on-primary-fixed-variant', 'hourglass_top'],
        'released' => ['bg-tertiary-fixed text-on-tertiary-fixed-variant', 'check_circle'],
        'voided' => ['bg-surface-container-high text-on-surface-variant line-through decoration-outline/50', 'block'],
    ];
    $listingStatus = [
        'pending_review' => 'bg-secondary-fixed text-on-secondary-fixed',
        'accepted' => 'bg-surface-container-high text-on-tertiary-fixed-variant',
        'rejected' => 'bg-error-container text-on-error-container',
        'sold' => 'bg-primary-container text-on-primary',
        'withdrawn' => 'bg-surface-container-high text-on-surface-variant',
    ];
    $tabs = [
        'orders' => ['receipt_long', $ordersTotal],
        'listings' => ['sell', $listingsTotal],
        'profile' => ['manage_accounts', null],
        'rewards' => ['loyalty', null],
    ];
    if ($user->is_seller) {
        $tabs['earnings'] = ['payments', null];
    }
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Email verification banner --}}
    @if (! $user->hasVerifiedEmail())
        <div class="flex flex-col items-start justify-between gap-space-sm rounded-2xl border border-secondary-container/30 bg-secondary-fixed/40 p-space-md sm:flex-row sm:items-center">
            <div class="flex items-center gap-space-sm text-on-secondary-fixed">
                <span class="material-symbols-outlined text-[24px] text-secondary">mark_email_unread</span>
                <span class="text-body-md font-body-md font-semibold">{{ __('dashboard.verify_banner.message') }}</span>
            </div>
            <div class="flex items-center gap-space-sm">
                @if (session('verify_status'))
                    <span class="text-label-md font-label-md font-bold text-on-tertiary-fixed-variant">{{ session('verify_status') }}</span>
                @else
                    <button wire:click="resendVerification" class="rounded-xl bg-orange-brand-cta px-space-md py-2 text-label-md font-label-md font-bold text-on-secondary transition-colors hover:bg-secondary">
                        {{ __('dashboard.verify_banner.resend') }}
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- Greeting header --}}
    <div class="flex flex-col justify-between gap-space-lg lg:flex-row lg:items-center">
        <div class="flex items-center gap-space-md">
            <div class="relative">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-container text-on-primary shadow-md">
                    <span class="material-symbols-outlined text-[32px]">person</span>
                </div>
                @if ($user->hasVerifiedEmail())
                    <div class="absolute -bottom-1 -left-1 flex h-6 w-6 items-center justify-center rounded-full bg-surface-container-lowest shadow-sm">
                        <span class="material-symbols-outlined text-[16px] text-on-tertiary-container" style="font-variation-settings:'FILL' 1;">check_circle</span>
                    </div>
                @endif
            </div>
            <div class="flex flex-col">
                <h1 class="text-headline-md font-headline-md text-on-surface">{{ __('dashboard.welcome', ['name' => $user->name]) }}</h1>
                <div class="mt-1 flex items-center gap-space-md text-body-md font-body-md text-on-surface-variant">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">mail</span>
                        <span dir="ltr">{{ $user->email }}</span>
                    </span>
                    <span class="h-1 w-1 rounded-full bg-outline-variant"></span>
                    <span class="flex items-center gap-1 {{ $user->hasVerifiedEmail() ? 'text-on-tertiary-fixed-variant' : 'text-secondary' }}">
                        <span class="material-symbols-outlined text-[16px]">{{ $user->hasVerifiedEmail() ? 'verified_user' : 'schedule' }}</span>
                        <span>{{ $user->hasVerifiedEmail() ? __('dashboard.profile.email_verified') : __('dashboard.profile.email_unverified') }}</span>
                    </span>
                </div>
            </div>
        </div>
        @if ($user->is_seller)
            <a href="{{ route('sell') }}" wire:navigate class="flex h-11 items-center gap-space-xs self-start rounded-xl bg-orange-brand-cta px-space-lg text-title-md font-title-md text-on-secondary shadow-sm transition-transform hover:bg-secondary active:scale-95 lg:self-auto">
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span>{{ __('dashboard.listings.new') }}</span>
            </a>
        @endif
    </div>

    {{-- Quick stats --}}
    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
        @php
            $upcoming = $upcomingCount;
            $activeListings = $activeListingsCount;
            $cards = [
                ['confirmation_number', $upcoming, __('dashboard.tabs.orders')],
                ['storefront', $activeListings, __('dashboard.listings.heading')],
                ['account_balance_wallet', 0, __('dashboard.rewards.heading')],
                ['stars', 0, __('dashboard.rewards.points')],
            ];
        @endphp
        @foreach ($cards as [$icon, $value, $label])
            <div class="flex items-center justify-between rounded-2xl bg-surface-container-lowest p-space-md shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                <div class="flex flex-col">
                    <span class="text-label-md font-label-md text-on-surface-variant">{{ $label }}</span>
                    <span class="mt-1 text-headline-lg font-headline-lg text-primary-container">{{ $value }}</span>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-surface-container-low text-primary-container">
                    <span class="material-symbols-outlined text-[26px]">{{ $icon }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tab bar --}}
    <div class="flex items-center gap-space-xs overflow-x-auto rounded-2xl bg-surface-container-lowest p-1.5 shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
        @foreach ($tabs as $key => [$icon, $count])
            <button type="button" wire:click="selectTab('{{ $key }}')"
                    class="flex h-12 min-w-[150px] flex-1 items-center justify-center gap-space-xs rounded-xl px-space-md text-title-md font-title-md transition-all {{ $tab === $key ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface' }}">
                <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
                <span>{{ __("dashboard.tabs.$key") }}</span>
                @if ($count)
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-secondary-fixed text-label-sm font-label-sm text-on-secondary-fixed-variant">{{ $count }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- ORDERS --}}
    @if ($tab === 'orders')
        <div class="flex flex-col gap-space-md">
            @if (session('order_status'))
                <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('order_status') }}
                </div>
            @endif
            @if (session('order_error'))
                <div class="flex items-center gap-2 rounded-xl border border-error/30 bg-error-container/40 px-space-md py-space-sm text-label-md font-label-md text-on-error-container" role="alert">
                    <span class="material-symbols-outlined text-[18px]">error</span>{{ session('order_error') }}
                </div>
            @endif
            @forelse ($orders as $order)
                @php($paid = in_array($order->status, ['paid', 'attended', 'released'], true))
                <div class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                    <div class="flex flex-col gap-space-sm sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-space-xs">
                                @php($awaiting = $order->hasPendingManualPayment())
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-md font-label-md {{ $awaiting ? $orderStatus['pending'] : ($orderStatus[$order->status] ?? 'bg-surface-container-high text-on-surface-variant') }}">
                                    @if ($awaiting)<span class="material-symbols-outlined text-[14px]" aria-hidden="true">hourglass_top</span>@endif
                                    {{ $awaiting ? __('dashboard.orders.awaiting_confirmation') : __('dashboard.status.'.$order->status) }}
                                </span>
                                <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $order->order_number }}</span>
                            </div>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $order->created_at?->isoFormat('D MMM YYYY') }}</span>
                        </div>
                        <div class="text-end">
                            <span class="block text-label-sm font-label-sm text-outline">{{ __('dashboard.orders.total') }}</span>
                            <span class="text-title-md font-title-md font-bold text-primary-container">{{ $order->total()->format($locale) }}</span>
                        </div>
                    </div>

                    @foreach ($order->items as $it)
                        <div class="flex flex-wrap items-center gap-space-sm rounded-xl bg-surface-container-low p-space-sm">
                            @if ($it->listing?->sector)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-lowest px-2.5 py-1 text-label-sm font-label-sm font-bold text-on-surface"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $it->listing->sector->color }}" aria-hidden="true"></span>{{ $it->listing->sector->code }}</span>
                            @endif
                            <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $it->listing?->event?->matchTitle }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $it->listing?->event?->venue?->name }} · {{ $it->listing?->event?->starts_at?->locale($locale)->isoFormat('D MMM YYYY') }}</span>
                            @if ($paid && $it->listing)
                                <a href="{{ route('tickets.download', $it->listing->id) }}" class="ms-auto inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-3 py-1.5 text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-highest">
                                    <span class="material-symbols-outlined text-[18px]">download</span>{{ __('dashboard.orders.download') }}
                                </a>
                            @endif
                        </div>
                    @endforeach

                    @if (in_array($order->status, ['paid', 'attended'], true))
                        <div class="flex flex-col gap-space-sm border-t border-surface-variant/40 pt-space-sm">
                            @if ($order->hasOpenIssue())
                                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-secondary-fixed px-3 py-1.5 text-label-md font-label-md font-bold text-on-secondary-fixed" role="status">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true" style="font-variation-settings:'FILL' 1;">flag</span>{{ __('dashboard.orders.report_open') }}
                                </span>
                            @elseif ($reportingOrderId === $order->id)
                                <form wire:submit="reportIssue({{ $order->id }}, $wire.reportReason)" class="flex flex-col gap-space-sm rounded-xl border border-outline-variant/40 bg-surface-container-low p-space-md" aria-labelledby="report-h-{{ $order->id }}">
                                    <div class="flex flex-col gap-space-xs">
                                        <h4 id="report-h-{{ $order->id }}" class="flex items-center gap-space-xs text-title-md font-title-md text-on-surface">
                                            <span class="material-symbols-outlined text-[22px] text-secondary" aria-hidden="true">flag</span>{{ __('dashboard.orders.report_heading') }}
                                        </h4>
                                        <x-guarantee-badge size="sm" />
                                        <p class="text-label-md font-label-md text-on-surface-variant">{{ __('dashboard.orders.report_help') }}</p>
                                    </div>
                                    <div class="flex flex-col gap-space-xs">
                                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="report-{{ $order->id }}">{{ __('dashboard.orders.report_reason_label') }}</label>
                                        <textarea wire:model="reportReason" id="report-{{ $order->id }}" rows="4" maxlength="1000" @error('reportReason') aria-invalid="true" aria-describedby="report-err-{{ $order->id }}" @enderror class="w-full resize-y rounded-xl bg-surface-container-lowest px-4 py-3 text-body-md font-body-md text-on-surface focus:ring-2 focus:ring-primary-container focus:outline-none @error('reportReason') ring-2 ring-error @enderror"></textarea>
                                        @error('reportReason') <p id="report-err-{{ $order->id }}" class="flex items-center gap-1 text-label-sm font-label-sm text-error" role="alert"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">error</span>{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex flex-col-reverse gap-space-sm sm:flex-row sm:items-center">
                                        <button type="submit" wire:loading.attr="disabled" wire:target="reportIssue" class="inline-flex h-11 items-center justify-center gap-1 rounded-xl bg-error px-space-lg text-label-md font-label-md font-bold text-on-error transition-colors hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-error focus-visible:ring-offset-2 disabled:opacity-60">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>{{ __('dashboard.orders.report_submit') }}
                                        </button>
                                        <button type="button" wire:click="closeReport" class="inline-flex h-11 items-center justify-center rounded-xl bg-surface-container-high px-space-lg text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-highest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('dashboard.orders.report_cancel') }}</button>
                                    </div>
                                </form>
                            @else
                                <button type="button" wire:click="openReport({{ $order->id }})" class="inline-flex min-h-[40px] items-center gap-1 self-start rounded-lg px-space-sm py-2 text-label-md font-label-md font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high hover:text-error focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">flag</span>{{ __('dashboard.orders.report') }}
                                </button>
                            @endif
                        </div>
                    @endif

                    @if ($order->status === 'pending')
                        {{-- Buyer may abandon a pending order (no money moved; server re-checks ownership + state). --}}
                        <div class="flex flex-col gap-space-sm border-t border-surface-variant/40 pt-space-sm">
                            @if ($confirmingCancelOrderId === $order->id)
                                <div class="flex flex-col gap-space-sm rounded-xl border border-secondary-container/30 bg-secondary-fixed/40 p-space-md" role="alertdialog" aria-labelledby="co-{{ $order->id }}">
                                    <p id="co-{{ $order->id }}" class="flex items-start gap-space-xs text-label-md font-label-md text-on-secondary-fixed">
                                        <span class="material-symbols-outlined text-[20px] text-secondary" aria-hidden="true">event_seat</span>{{ __('dashboard.orders.cancel_confirm') }}
                                    </p>
                                    <div class="flex flex-col-reverse gap-space-sm sm:flex-row sm:items-center">
                                        <button type="button" wire:click="cancelPendingOrder({{ $order->id }})" wire:loading.attr="disabled" wire:target="cancelPendingOrder" class="inline-flex h-11 items-center justify-center rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">{{ __('dashboard.orders.cancel_yes') }}</button>
                                        <button type="button" wire:click="keepOrder" class="inline-flex h-11 items-center justify-center rounded-xl bg-surface-container-lowest px-space-lg text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-high focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('dashboard.orders.cancel_keep') }}</button>
                                    </div>
                                </div>
                            @else
                                <button type="button" wire:click="askCancelOrder({{ $order->id }})" class="inline-flex min-h-[40px] items-center gap-1 self-start rounded-lg px-space-sm py-2 text-label-md font-label-md font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-high hover:text-error focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>{{ __('dashboard.orders.cancel') }}
                                </button>
                            @endif
                        </div>
                    @endif

                    @if ($order->status === 'paid')
                        {{-- Confirm-attendance is only offered once the event has started (server also guards). --}}
                        @php($eventStarted = $order->items->contains(fn ($i) => $i->listing?->event?->starts_at?->isPast()))
                        <div class="flex items-center justify-between gap-space-sm border-t border-surface-variant/40 pt-space-sm">
                            <span class="flex items-center gap-1 text-label-md font-label-md text-on-surface-variant"><span class="material-symbols-outlined text-[18px]">schedule</span>{{ __('dashboard.orders.awaiting_payout') }}</span>
                            @if ($eventStarted)
                                <button wire:click="confirmAttendance({{ $order->id }})" class="inline-flex items-center gap-1 rounded-lg bg-primary-container px-space-md py-2 text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-primary">
                                    <span class="material-symbols-outlined text-[18px]">how_to_reg</span>{{ __('dashboard.orders.confirm_attendance') }}
                                </button>
                            @endif
                        </div>
                    @elseif ($order->status === 'released')
                        <div class="flex items-center gap-1 border-t border-surface-variant/40 pt-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant">
                            <span class="material-symbols-outlined text-[18px]">paid</span>{{ __('dashboard.orders.payout_released') }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="flex flex-col items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-xl text-center shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                        <span class="material-symbols-outlined text-[32px]">confirmation_number</span>
                    </div>
                    <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('dashboard.orders.empty') }}</p>
                    <a href="{{ route('home') }}" wire:navigate class="flex h-11 items-center gap-space-xs rounded-xl bg-primary-container px-space-lg text-title-md font-title-md text-on-primary transition-colors hover:bg-primary">
                        <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('dashboard.orders.browse') }}
                    </a>
                </div>
            @endforelse
            @if ($orders->hasPages())
                <div class="mt-space-sm">{{ $orders->links() }}</div>
            @endif
        </div>
    @endif

    {{-- LISTINGS --}}
    @if ($tab === 'listings')
        @if (session('listing_status'))
            <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('listing_status') }}
            </div>
        @endif
        @if (session('listing_error'))
            <div class="flex items-center gap-2 rounded-xl border border-error/30 bg-error-container/40 px-space-md py-space-sm text-label-md font-label-md text-on-error-container" role="alert">
                <span class="material-symbols-outlined text-[18px]">error</span>{{ session('listing_error') }}
            </div>
        @endif
        <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
            @forelse ($listings as $listing)
                <div class="flex flex-col gap-space-sm rounded-2xl bg-surface-container-lowest p-space-lg shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                    <div class="flex items-center justify-between">
                        <span class="rounded-full px-2.5 py-1 text-label-md font-label-md {{ $listingStatus[$listing->status] ?? 'bg-surface-container-high text-on-surface-variant' }}">{{ __('dashboard.status.'.$listing->status) }}</span>
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">#{{ $listing->id }}</span>
                    </div>
                    <h3 class="text-headline-sm font-headline-sm text-on-surface">{{ $listing->event?->name ?? '—' }}</h3>
                    <div class="mt-1 flex items-center justify-between rounded-xl bg-surface-container-low p-space-sm">
                        <div class="flex flex-col">
                            <span class="text-label-sm font-label-sm text-outline">{{ $listing->quantity }} × {{ __('dashboard.tabs.listings') }}</span>
                        </div>
                        <div class="text-end">
                            <span class="block text-label-sm font-label-sm text-outline">{{ __('dashboard.orders.total') }}</span>
                            <span class="text-headline-sm font-headline-sm text-orange-brand-text">{{ $listing->price()->format($locale) }}</span>
                        </div>
                    </div>
                    @if (in_array($listing->id, $withdrawableIds, true))
                        @if ($confirmingWithdrawId === $listing->id)
                            <div class="flex flex-col gap-space-sm rounded-xl border border-secondary-container/30 bg-secondary-fixed/40 p-space-md" role="alertdialog" aria-labelledby="wd-{{ $listing->id }}">
                                <p id="wd-{{ $listing->id }}" class="flex items-start gap-space-xs text-label-md font-label-md text-on-secondary-fixed">
                                    <span class="material-symbols-outlined text-[20px] text-secondary" aria-hidden="true">undo</span>{{ __('dashboard.listings.withdraw_confirm') }}
                                </p>
                                <div class="flex flex-col-reverse gap-space-sm sm:flex-row sm:items-center">
                                    <button type="button" wire:click="withdraw({{ $listing->id }})" wire:loading.attr="disabled" wire:target="withdraw" class="inline-flex h-11 items-center justify-center rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">{{ __('dashboard.listings.withdraw_yes') }}</button>
                                    <button type="button" wire:click="cancelWithdraw" class="inline-flex h-11 items-center justify-center rounded-xl bg-surface-container-lowest px-space-lg text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-high focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('dashboard.listings.withdraw_cancel') }}</button>
                                </div>
                            </div>
                        @else
                            <button type="button" wire:click="askWithdraw({{ $listing->id }})" class="inline-flex min-h-[40px] items-center gap-1 self-start rounded-lg bg-surface-container-high px-space-md py-2 text-label-md font-label-md font-bold text-primary transition-colors hover:bg-surface-container-highest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">undo</span>{{ __('dashboard.listings.withdraw') }}
                            </button>
                        @endif
                    @endif
                </div>
            @empty
                <div class="col-span-full flex flex-col items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-xl text-center shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                        <span class="material-symbols-outlined text-[32px]">sell</span>
                    </div>
                    <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('dashboard.listings.empty') }}</p>
                    <a href="{{ route('sell') }}" wire:navigate class="flex h-11 items-center gap-space-xs rounded-xl bg-orange-brand-cta px-space-lg text-title-md font-title-md text-on-secondary transition-colors hover:bg-secondary">
                        <span class="material-symbols-outlined text-[20px]">add_circle</span>{{ __('dashboard.listings.new') }}
                    </a>
                </div>
            @endforelse
        </div>
        @if ($listings->hasPages())
            <div class="mt-space-sm">{{ $listings->links() }}</div>
        @endif
    @endif

    {{-- EARNINGS (sellers only; read-only) --}}
    @if ($tab === 'earnings' && $earnings)
        <div class="flex flex-col gap-space-md">
            @if ($earnings['totals'])
                <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($earnings['totals'] as $cur => $t)
                        <div class="flex flex-col gap-space-sm rounded-2xl bg-surface-container-lowest p-space-md shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1 text-label-md font-label-md font-bold text-primary-container">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
                                    <span dir="ltr">{{ $cur }}</span>
                                </span>
                            </div>
                            <div class="flex flex-col rounded-xl bg-secondary-fixed/40 p-space-sm">
                                <span class="flex items-center gap-1 text-label-sm font-label-sm text-on-secondary-fixed"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock_clock</span>{{ __('dashboard.earnings.total_held') }}</span>
                                <span class="text-headline-sm font-headline-sm text-on-secondary-fixed">{{ $t['held']->format($locale) }}</span>
                            </div>
                            <div class="flex flex-col rounded-xl bg-tertiary-fixed/40 p-space-sm">
                                <span class="flex items-center gap-1 text-label-sm font-label-sm text-on-tertiary-fixed-variant"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">check_circle</span>{{ __('dashboard.earnings.total_released') }}</span>
                                <span class="text-headline-sm font-headline-sm text-on-tertiary-fixed-variant">{{ $t['released']->format($locale) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if (count($earnings['rows']) > 0)
                <h2 class="text-title-md font-title-md text-primary-container">{{ __('dashboard.earnings.heading') }}</h2>
            @endif
            @forelse ($earnings['rows'] as $row)
                @php($pillSet = $earningStatus[$row->status] ?? ['bg-surface-container-high text-on-surface-variant', 'info'])
                @php($pill = $pillSet[0])
                @php($pillIcon = $pillSet[1])
                <div class="flex flex-col gap-space-sm rounded-2xl bg-surface-container-lowest p-space-lg shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)] sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 flex-col gap-1">
                        <span class="text-body-md font-body-md font-semibold text-on-surface">{{ $row->listing?->event?->matchTitle ?? '—' }}</span>
                        <span class="font-mono text-label-sm font-label-sm text-outline" dir="ltr">{{ $row->order?->order_number }}</span>
                        @if ($row->status === 'released' && $row->released_at)
                            <span class="flex items-center gap-1 text-label-sm font-label-sm text-on-surface-variant"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">event_available</span>{{ __('dashboard.earnings.released_at') }}: {{ $row->released_at->locale($locale)->isoFormat('D MMM YYYY') }}</span>
                        @elseif (in_array($row->status, ['held', 'releasable'], true) && $row->available_at)
                            <span class="flex items-center gap-1 text-label-sm font-label-sm text-on-surface-variant"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>{{ __('dashboard.earnings.available_at') }}: {{ $row->available_at->locale($locale)->isoFormat('D MMM YYYY') }}</span>
                        @endif
                        @if ($row->issue_open)
                            <span class="inline-flex w-fit items-center gap-1 rounded-full bg-error-container/60 px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-error-container"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">flag</span>{{ __('dashboard.earnings.issue_open') }}</span>
                        @endif
                    </div>
                    <div class="flex flex-row items-center justify-between gap-1 sm:flex-col sm:items-end sm:justify-start">
                        <span class="text-title-md font-title-md font-bold text-primary-container">{{ $row->amount->format($locale) }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-md font-label-md font-semibold {{ $pill }}" data-earning-status="{{ $row->status }}"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ $pillIcon }}</span>{{ __('dashboard.earnings.statuses.'.$row->status) }}</span>
                    </div>
                </div>
            @empty
                <div class="flex flex-col items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-xl text-center shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                        <span class="material-symbols-outlined text-[32px]" aria-hidden="true">payments</span>
                    </div>
                    <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('dashboard.earnings.empty') }}</p>
                    <a href="{{ route('sell') }}" wire:navigate class="flex h-11 items-center gap-space-xs rounded-xl bg-orange-brand-cta px-space-lg text-title-md font-title-md text-on-secondary transition-colors hover:bg-secondary">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_circle</span>{{ __('dashboard.listings.new') }}
                    </a>
                </div>
            @endforelse
        </div>
    @endif

    {{-- PROFILE --}}
    @if ($tab === 'profile')
        <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-2">
            {{-- Personal info --}}
            <form wire:submit="updateProfile" class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-[24px] text-primary-container">badge</span>
                    <h3 class="text-headline-sm font-headline-sm text-primary-container">{{ __('dashboard.profile.heading') }}</h3>
                </div>

                @if (session('profile_status'))
                    <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('profile_status') }}
                    </div>
                @endif

                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="p-name">{{ __('auth.fields.name') }}</label>
                    <input wire:model="name" id="p-name" type="text" class="h-12 w-full rounded-xl bg-surface-container-low px-4 text-body-md font-body-md text-on-surface transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('name') ring-2 ring-error @enderror">
                    @error('name') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="p-phone">{{ __('auth.fields.phone') }}</label>
                    <input wire:model="phone" id="p-phone" type="tel" dir="ltr" class="h-12 w-full rounded-xl bg-surface-container-low px-4 text-left text-body-md font-body-md text-on-surface transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('phone') ring-2 ring-error @enderror">
                    @error('phone') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-space-md">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="p-country">{{ __('auth.fields.country') }}</label>
                        <x-form.select wire:model.live="country_id" id="p-country">
                            <option value="">{{ __('auth.fields.choose') }}</option>
                            @foreach ($countries as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </x-form.select>
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface" for="p-city">{{ __('auth.fields.city') }}</label>
                        <x-form.select wire:model="city_id" id="p-city">
                            <option value="">{{ __('auth.fields.choose') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </x-form.select>
                    </div>
                </div>

                <button type="submit" class="mt-space-xs flex h-12 items-center justify-center gap-space-sm rounded-xl bg-primary-container text-title-md font-title-md font-bold text-on-primary transition-colors hover:bg-primary">
                    <span class="material-symbols-outlined text-[20px]">save</span>{{ __('dashboard.profile.save') }}
                </button>
            </form>

            {{-- Password --}}
            <form wire:submit="updatePassword" class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)]" x-data="{ s:false }">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-[24px] text-primary-container">security</span>
                    <h3 class="text-headline-sm font-headline-sm text-primary-container">{{ __('dashboard.profile.password_heading') }}</h3>
                </div>

                @if (session('password_status'))
                    <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('password_status') }}
                    </div>
                @endif

                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="current_password">{{ __('dashboard.profile.current_password') }}</label>
                    <input wire:model="current_password" id="current_password" type="password" autocomplete="current-password" class="h-12 w-full rounded-xl bg-surface-container-low px-4 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('current_password') ring-2 ring-error @enderror">
                    @error('current_password') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="new_password">{{ __('dashboard.profile.new_password') }}</label>
                    <input wire:model="new_password" id="new_password" type="password" autocomplete="new-password" class="h-12 w-full rounded-xl bg-surface-container-low px-4 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('new_password') ring-2 ring-error @enderror">
                    @error('new_password') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="new_password_confirmation">{{ __('dashboard.profile.new_password_confirmation') }}</label>
                    <input wire:model="new_password_confirmation" id="new_password_confirmation" type="password" autocomplete="new-password" class="h-12 w-full rounded-xl bg-surface-container-low px-4 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                </div>

                <button type="submit" class="mt-space-xs flex h-12 items-center justify-center gap-space-sm rounded-xl bg-surface-container-high text-title-md font-title-md font-semibold text-primary transition-colors hover:bg-surface-variant">
                    <span class="material-symbols-outlined text-[20px]">lock_reset</span>{{ __('dashboard.profile.update_password') }}
                </button>
            </form>
        </div>
    @endif

    {{-- REWARDS --}}
    @if ($tab === 'rewards')
        <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-3">
            <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl bg-primary-container p-space-xl text-on-primary shadow-md">
                <div class="absolute -right-8 -bottom-8 h-48 w-48 rounded-full bg-secondary-container/20 blur-2xl"></div>
                <div class="relative z-10 flex flex-col gap-space-sm">
                    <div class="flex items-center justify-between">
                        <span class="rounded-full bg-surface-container-lowest/15 px-3 py-1 text-label-md font-label-md text-primary-fixed-dim">{{ __('dashboard.rewards.heading') }}</span>
                        <span class="material-symbols-outlined text-[28px] text-secondary-fixed">workspace_premium</span>
                    </div>
                    <div class="mt-space-md">
                        <span class="block text-display-hero font-display-hero font-bold leading-none">0</span>
                        <span class="text-title-md font-title-md text-surface-variant">{{ __('dashboard.rewards.points') }}</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-center rounded-2xl bg-surface-container-lowest p-space-xl text-center shadow-[0_4px_20px_-2px_rgba(36,20,66,0.05)] lg:col-span-2">
                <div class="flex flex-col items-center gap-space-sm">
                    <span class="material-symbols-outlined text-[36px] text-outline">loyalty</span>
                    <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('dashboard.rewards.coming_soon') }}</p>
                </div>
            </div>
        </div>
    @endif
</div>

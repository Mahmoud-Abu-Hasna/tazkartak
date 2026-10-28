@php
    $locale = app()->getLocale();
    $o = $order;
    $ev = $item?->listing?->event;
    $sector = $item?->listing?->sector;
    $fee = \App\Support\Money::of($o->service_fee_minor, $o->currency);
    $secondsLeft = max(0, now()->diffInSeconds($o->reserved_until, false));
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
     x-data="{ left: {{ $secondsLeft }}, tick: null,
               get mm(){ return String(Math.floor(this.left/60)).padStart(2,'0') },
               get ss(){ return String(this.left%60).padStart(2,'0') } }"
     x-init="tick = setInterval(() => { if (left > 0) left--; }, 1000)">

    {{-- Seat-hold countdown --}}
    <div class="flex items-center justify-between gap-space-sm rounded-xl bg-surface-container-high/60 px-space-md py-space-sm">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-1 text-on-surface">
            <span class="material-symbols-outlined text-[22px] text-secondary-container" style="font-variation-settings:'FILL' 1;">timer</span>
            <span class="text-body-md font-body-md" x-show="left > 0">
                {{ __('checkout.hold_prefix') }}
                <span class="mx-1 rounded bg-surface-container-lowest px-1.5 py-0.5 font-headline-sm font-bold text-secondary-container" x-text="mm + ':' + ss"></span>
                {{ __('checkout.hold_suffix') }}
            </span>
            <span class="text-body-md font-body-md font-bold text-error" x-show="left <= 0" x-cloak>{{ __('checkout.hold_expired') }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-12">
        {{-- Recipient + payment --}}
        <div class="flex flex-col gap-space-lg lg:col-span-8">
            @if (session('checkout_error'))
                <div class="rounded-xl border border-error/30 bg-error-container/40 px-space-md py-space-sm text-body-md font-body-md text-on-error-container">{{ session('checkout_error') }}</div>
            @endif

            <form wire:submit="pay" class="flex flex-col gap-space-lg">
                {{-- Recipient --}}
                <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="mb-space-md flex items-center gap-space-sm">
                        <span class="material-symbols-outlined text-[22px] text-primary-container">person_pin</span>
                        <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('checkout.recipient') }}</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                        <div class="flex flex-col gap-space-xs sm:col-span-2">
                            <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.name') }}</label>
                            <input wire:model="name" type="text" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('name') ring-2 ring-error @enderror">
                            @error('name') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-col gap-space-xs">
                            <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.phone') }}</label>
                            <input wire:model="phone" type="tel" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                        </div>
                        <div class="flex flex-col gap-space-xs">
                            <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.email') }}</label>
                            <input wire:model="email" type="email" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                            @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Payment methods (filtered by order country) --}}
                <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="mb-space-md flex items-center justify-between">
                        <div class="flex items-center gap-space-sm">
                            <span class="material-symbols-outlined text-[22px] text-primary-container">credit_card</span>
                            <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('checkout.payment') }}</h2>
                        </div>
                        <span class="flex items-center gap-1 rounded-full bg-surface-container-high px-3 py-1 text-label-sm font-label-sm text-on-tertiary-container">
                            <span class="material-symbols-outlined text-[14px]">lock</span>{{ __('checkout.encrypted') }}
                        </span>
                    </div>
                    @error('methodCode') <p class="mb-2 text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                        @foreach ($methods as $m)
                            <label class="flex cursor-pointer items-center gap-space-sm rounded-xl border p-space-md transition-all {{ $methodCode === $m->code ? 'border-secondary-container bg-surface-container-high/70' : 'border-transparent bg-surface-container-low hover:bg-surface-container' }}">
                                <input type="radio" wire:model="methodCode" value="{{ $m->code }}" class="h-4 w-4 accent-secondary-container">
                                <span class="text-title-md font-title-md font-bold text-primary">{{ $m->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="pay" x-bind:disabled="left <= 0"
                        class="flex h-14 w-full items-center justify-center gap-space-sm rounded-xl bg-secondary-container text-headline-sm font-headline-sm font-bold text-on-secondary shadow-lg transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                    <span class="material-symbols-outlined text-[24px]">lock</span>
                    <span wire:loading.remove wire:target="pay">{{ __('checkout.pay') }} — {{ $o->total()->format($locale) }}</span>
                    <span wire:loading wire:target="pay">…</span>
                </button>
            </form>
        </div>

        {{-- Summary --}}
        <aside class="flex flex-col gap-space-md lg:col-span-4">
            <div class="overflow-hidden rounded-2xl border border-surface-variant/40 bg-surface-container-lowest shadow-md">
                <div class="bg-gradient-to-br from-primary-container to-primary p-space-md text-on-primary">
                    <span class="text-label-sm font-label-sm text-primary-fixed-dim">{{ $ev?->category?->name }}</span>
                    <h1 class="text-headline-sm font-headline-sm font-bold">{{ $ev?->matchTitle }}</h1>
                    <p class="mt-1 text-label-md font-label-md text-surface-variant">{{ $ev?->starts_at?->locale($locale)->isoFormat('D MMM YYYY • h:mm A') }} · {{ $ev?->venue?->name }}</p>
                </div>
                <div class="flex flex-col gap-space-sm p-space-md">
                    <div class="flex items-center justify-between rounded-xl bg-surface-container-low p-space-sm">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold text-white" style="background: {{ $sector?->color ?? '#241442' }}">{{ $sector?->code }}</span>
                        <span class="text-body-md font-body-md text-on-surface">{{ $sector?->name }}</span>
                    </div>
                    @if ($item?->listing?->seatInfo())
                        <p class="text-label-md font-label-md text-on-surface-variant">{{ $item->listing->seatInfo() }}</p>
                    @endif

                    <dl class="flex flex-col gap-2 pt-space-xs text-body-md font-body-md">
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.subtotal') }} ({{ $item?->quantity }}×)</dt><dd class="font-semibold text-on-surface">{{ $o->subtotal()->format($locale) }}</dd></div>
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.service_fee') }}</dt><dd class="font-semibold text-on-surface">{{ $fee->format($locale) }}</dd></div>
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.vat') }}</dt><dd class="font-semibold text-on-surface">{{ $o->vat()->format($locale) }}</dd></div>
                    </dl>
                    <div class="my-1 border-t border-dashed border-outline-variant/60"></div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-title-md font-title-md font-bold text-primary">{{ __('checkout.total') }}</span>
                        <span class="text-headline-md font-headline-md font-bold text-secondary-container">{{ $o->total()->format($locale) }}</span>
                    </div>
                    <div class="pt-space-sm"><x-guarantee-badge size="sm" /></div>
                </div>
            </div>
        </aside>
    </div>
</div>

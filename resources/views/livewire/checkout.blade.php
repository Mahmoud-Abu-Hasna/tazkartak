@php
    use Illuminate\Support\Facades\Lang;
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $o = $order;
    $ev = $item?->listing?->event;
    $sector = $item?->listing?->sector;
    $fee = \App\Support\Money::of($o->service_fee_minor, $o->currency);
    $secondsLeft = (int) max(0, now()->diffInSeconds($o->reserved_until, false));
    $steps = [1 => 'step1', 2 => 'step2', 3 => 'step3'];
    $activeStep = 2;
@endphp

<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $isRtl ? 'rtl' : 'ltr' }}"
     x-data="{ left: {{ $secondsLeft }}, tick: null,
               get mm(){ return String(Math.floor(this.left / 60)).padStart(2,'0') },
               get ss(){ return String(Math.floor(this.left) % 60).padStart(2,'0') } }"
     x-init="tick = setInterval(() => { if (left > 0) left--; }, 1000)">

    {{-- Stepper + back --}}
    <div class="flex flex-col gap-space-md sm:flex-row sm:items-center sm:justify-between">
        <nav class="flex items-center gap-space-xs">
            @foreach ($steps as $n => $key)
                @php($state = $n < $activeStep ? 'done' : ($n === $activeStep ? 'active' : 'todo'))
                <div class="flex items-center gap-1.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-label-md font-label-md font-bold
                        {{ $state === 'active' ? 'bg-primary-container text-on-primary' : ($state === 'done' ? 'bg-tertiary-container text-tertiary-fixed-dim' : 'bg-surface-container-high text-on-surface-variant') }}">
                        @if ($state === 'done')<span class="material-symbols-outlined text-[16px]">check</span>@else{{ $n }}@endif
                    </span>
                    <span class="hidden text-label-md font-label-md font-semibold sm:inline {{ $state === 'active' ? 'text-primary' : 'text-on-surface-variant' }}">{{ __("checkout.$key") }}</span>
                </div>
                @if (! $loop->last)
                    <span class="material-symbols-outlined text-[18px] text-outline">{{ $isRtl ? 'chevron_left' : 'chevron_right' }}</span>
                @endif
            @endforeach
        </nav>
        @if ($ev)
            <a href="{{ route('events.show', $ev->slug) }}" wire:navigate class="flex items-center gap-1 text-label-md font-label-md font-semibold text-on-surface-variant transition-colors hover:text-primary">
                <span class="material-symbols-outlined text-[18px]">{{ $isRtl ? 'arrow_forward' : 'arrow_back' }}</span>{{ __('checkout.back_to_events') }}
            </a>
        @endif
    </div>

    {{-- Seat-hold countdown --}}
    <div class="flex items-center justify-between gap-space-sm rounded-xl bg-surface-container-high/60 px-space-md py-space-sm">
        <div class="flex flex-wrap items-center gap-x-space-sm gap-y-1 text-on-surface">
            <span class="material-symbols-outlined text-[22px] text-secondary-container" style="font-variation-settings:'FILL' 1;">timer</span>
            <span class="text-body-md font-body-md" x-show="left > 0">
                {{ __('checkout.hold_prefix') }}
                <span class="mx-1 rounded bg-surface-container-lowest px-1.5 py-0.5 font-headline-sm font-bold text-orange-brand-text" x-text="mm + ':' + ss"></span>
                {{ __('checkout.hold_suffix') }}
            </span>
            <span class="text-body-md font-body-md font-bold text-error" x-show="left <= 0" x-cloak>{{ __('checkout.hold_expired') }}</span>
        </div>
        <span class="hidden shrink-0 items-center gap-1 rounded-full bg-secondary-container/20 px-2.5 py-1 text-label-sm font-label-sm font-semibold text-orange-brand-text-strong sm:inline-flex">
            <span class="material-symbols-outlined text-[14px]">lock_clock</span>{{ __('checkout.hold_badge') }}
        </span>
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
                        <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('checkout.digital_delivery') }}</h2>
                    </div>

                    <div class="mb-space-md flex items-start gap-space-sm rounded-xl bg-tertiary-container/25 p-space-md">
                        <span class="material-symbols-outlined text-[20px] text-emerald-brand-text" style="font-variation-settings:'FILL' 1;">bolt</span>
                        <div class="flex flex-col gap-0.5">
                            <span class="text-label-md font-label-md font-bold text-on-surface">{{ __('checkout.delivery_title') }}</span>
                            <span class="text-label-md font-label-md text-on-surface-variant">{{ __('checkout.delivery_desc') }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                        <div class="flex flex-col gap-space-xs sm:col-span-2">
                            <label for="co-name" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.name') }}</label>
                            <input wire:model="name" id="co-name" autocomplete="name" type="text" class="h-12 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('name') ring-2 ring-error @enderror">
                            @error('name') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-col gap-space-xs">
                            <label for="co-phone" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.phone') }}</label>
                            <input wire:model="phone" id="co-phone" autocomplete="tel" aria-describedby="co-phone-hint" type="tel" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                            <p id="co-phone-hint" class="text-label-sm font-label-sm text-on-surface-variant">{{ __('checkout.phone_hint') }}</p>
                        </div>
                        <div class="flex flex-col gap-space-xs">
                            <label for="co-email" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('auth.fields.email') }}</label>
                            <input wire:model="email" id="co-email" autocomplete="email" aria-describedby="co-email-hint" type="email" dir="ltr" class="h-12 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                            @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                            <p id="co-email-hint" class="text-label-sm font-label-sm text-on-surface-variant">{{ __('checkout.email_hint') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Payment methods (filtered by order country; gateway hosts card entry) --}}
                <div class="rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="mb-space-xs flex items-center justify-between">
                        <div class="flex items-center gap-space-sm">
                            <span class="material-symbols-outlined text-[22px] text-primary-container">credit_card</span>
                            <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('checkout.payment') }}</h2>
                        </div>
                        <span class="flex items-center gap-1 rounded-full bg-surface-container-high px-3 py-1 text-label-sm font-label-sm text-emerald-brand-text">
                            <span class="material-symbols-outlined text-[14px]">lock</span>{{ __('checkout.encrypted') }}
                        </span>
                    </div>
                    <p class="mb-space-md text-label-md font-label-md text-on-surface-variant">{{ __('checkout.payment_secure') }}</p>
                    @error('methodCode') <p class="mb-2 text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                        @foreach ($methods as $m)
                            @php($badge = Lang::has("checkout.method_badge.$m->code") ? __("checkout.method_badge.$m->code") : null)
                            @php($desc = Lang::has("checkout.method_desc.$m->code") ? __("checkout.method_desc.$m->code") : null)
                            <label class="flex cursor-pointer items-start gap-space-sm rounded-xl border p-space-md transition-all {{ $methodCode === $m->code ? 'border-secondary-container bg-surface-container-high/70' : 'border-transparent bg-surface-container-low hover:bg-surface-container' }}">
                                <input type="radio" wire:model="methodCode" value="{{ $m->code }}" class="mt-1 h-4 w-4 accent-secondary-container">
                                <div class="flex flex-1 flex-col gap-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-title-md font-title-md font-bold text-primary">{{ $m->name }}</span>
                                        @if ($badge)
                                            <span class="rounded bg-primary-container px-1.5 py-0.5 text-label-sm font-label-sm font-bold text-on-primary">{{ $badge }}</span>
                                        @endif
                                    </div>
                                    @if ($desc)
                                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $desc }}</span>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>

                    {{-- Manual methods: $selected, $manualConfig, $whatsappUrl; props $proof (upload), $whatsappConfirmed --}}
                    @if ($selected?->is_manual)
                        @php($instructions = trim((string) ($manualConfig['instructions_'.$locale] ?? $manualConfig['instructions_en'] ?? $manualConfig['instructions_ar'] ?? '')))
                        @php($isBank = $selected->code === 'bank_transfer')
                        <div class="mt-space-md flex flex-col gap-space-md rounded-xl border border-secondary-container/30 bg-surface-container-low p-space-md" data-manual-method="{{ $selected->code }}">
                            <div class="flex items-center gap-space-sm">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-container/10 text-primary-container"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $isBank ? 'account_balance' : 'chat' }}</span></span>
                                <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ $isBank ? __('checkout.bank_title') : __('checkout.whatsapp_title') }}</h3>
                            </div>

                            @if ($isBank)
                                <dl class="flex flex-col divide-y divide-surface-variant/60 rounded-xl bg-surface-container-lowest px-space-md text-body-md font-body-md">
                                    <div class="flex items-center justify-between gap-space-sm py-2"><dt class="text-on-surface-variant">{{ __('checkout.bank_name') }}</dt><dd class="text-end font-semibold text-on-surface">{{ $manualConfig['bank_name'] ?? '' }}</dd></div>
                                    <div class="flex items-center justify-between gap-space-sm py-2"><dt class="text-on-surface-variant">{{ __('checkout.account_name') }}</dt><dd class="text-end font-semibold text-on-surface">{{ $manualConfig['account_name'] ?? '' }}</dd></div>
                                    <div class="flex items-center justify-between gap-space-sm py-2"><dt class="text-on-surface-variant">{{ __('checkout.iban') }}</dt><dd class="break-all font-mono font-semibold text-on-surface" dir="ltr">{{ $manualConfig['iban'] ?? '' }}</dd></div>
                                    <div class="flex items-center justify-between gap-space-sm py-2"><dt class="text-on-surface-variant">{{ __('checkout.transfer_amount') }}</dt><dd class="text-end text-title-md font-title-md font-bold text-orange-brand-text">{{ $o->total()->format($locale) }}</dd></div>
                                </dl>
                            @endif

                            @if ($instructions !== '')
                                <p class="whitespace-pre-line text-label-md font-label-md leading-relaxed text-on-surface-variant">{{ $instructions }}</p>
                            @endif

                            @unless ($isBank)
                                @if ($whatsappUrl)
                                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-tertiary-fixed-dim px-space-md text-label-md font-label-md font-bold text-on-tertiary-fixed transition-colors hover:brightness-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container sm:w-fit">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>{{ __('checkout.whatsapp_open') }}
                                    </a>
                                @endif
                                <label class="flex cursor-pointer items-start gap-space-sm rounded-xl bg-surface-container-lowest p-space-sm text-label-md font-label-md text-on-surface">
                                    <input type="checkbox" wire:model="whatsappConfirmed" class="mt-0.5 h-4 w-4 accent-secondary-container">
                                    <span>{{ __('checkout.whatsapp_confirm') }}</span>
                                </label>
                                @error('whatsappConfirmed') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                            @endunless

                            <div class="flex flex-col gap-space-xs">
                                <label for="proof-input" class="text-label-md font-label-md font-semibold text-on-surface">{{ $isBank ? __('checkout.proof_label') : __('checkout.proof_optional_label') }}</label>
                                <input id="proof-input" type="file" wire:model="proof" accept="image/png,image/jpeg,image/webp"
                                       class="block w-full cursor-pointer rounded-xl bg-surface-container-lowest text-label-md font-label-md text-on-surface-variant file:me-space-sm file:cursor-pointer file:border-0 file:bg-primary-container file:px-space-md file:py-3 file:text-label-md file:font-bold file:text-on-primary hover:file:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container @error('proof') ring-2 ring-error @enderror">
                                @if ($isBank)<p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('checkout.proof_hint') }}</p>@endif
                                <div wire:loading wire:target="proof" class="flex items-center gap-1 text-label-sm font-label-sm text-on-surface-variant">
                                    <span class="material-symbols-outlined animate-spin text-[16px]" aria-hidden="true">progress_activity</span>…
                                </div>
                                @if ($proof)
                                    <div wire:loading.remove wire:target="proof" class="flex items-center gap-space-sm rounded-xl bg-surface-container-lowest p-space-xs">
                                        @if (method_exists($proof, 'isPreviewable') && $proof->isPreviewable())
                                            <img src="{{ $proof->temporaryUrl() }}" alt="" class="h-14 w-14 rounded-lg object-cover">
                                        @endif
                                        <span class="inline-flex min-w-0 items-center gap-1 text-label-sm font-label-sm font-semibold text-emerald-brand-text"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">check_circle</span><span class="truncate" dir="ltr">{{ $proof->getClientOriginalName() }}</span></span>
                                    </div>
                                @endif
                                @error('proof') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col gap-space-xs">
                    <button type="submit" wire:loading.attr="disabled" wire:target="pay" x-bind:disabled="left <= 0"
                            class="flex h-14 w-full items-center justify-center gap-space-sm rounded-xl bg-orange-brand-cta text-headline-sm font-headline-sm font-bold text-on-secondary shadow-lg transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                        <span class="material-symbols-outlined text-[24px]">lock</span>
                        <span wire:loading.remove wire:target="pay">{{ $selected?->is_manual ? __('checkout.submit_manual') : __('checkout.pay') }} — {{ $o->total()->format($locale) }}</span>
                        <span wire:loading wire:target="pay">…</span>
                    </button>
                    <p class="text-center text-label-sm font-label-sm text-on-surface-variant">{{ $selected?->is_manual ? __('checkout.manual_note') : __('checkout.redirect_note') }}</p>
                </div>
            </form>
        </div>

        {{-- Summary --}}
        <aside class="flex flex-col gap-space-md lg:col-span-4">
            <div class="overflow-hidden rounded-2xl border border-surface-variant/40 bg-surface-container-lowest shadow-md">
                <div class="relative overflow-hidden bg-gradient-to-br from-primary-container to-primary p-space-md text-on-primary">
                    <div class="mb-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 rounded-full bg-on-primary/10 px-2 py-0.5 text-label-sm font-label-sm font-semibold text-secondary-fixed">{{ $ev?->category?->name }}</span>
                        @if ($ev?->is_derby)
                            <span class="inline-flex items-center gap-1 rounded-full bg-secondary-fixed px-2 py-0.5 text-label-sm font-label-sm font-bold text-on-secondary-fixed-variant">
                                <span class="material-symbols-outlined text-[13px]">local_fire_department</span>{{ __('browse.category.chip_derby') }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-headline-sm font-headline-sm font-bold">{{ $ev?->matchTitle }}</h1>
                    <p class="mt-1 text-label-md font-label-md text-surface-variant">{{ $ev?->starts_at?->locale($locale)->isoFormat('D MMM YYYY • h:mm A') }} · {{ $ev?->venue?->name }}</p>
                </div>

                <div class="flex flex-col gap-space-sm p-space-md">
                    <span class="text-label-md font-label-md font-semibold text-on-surface-variant">{{ __('checkout.seat_details') }}</span>
                    <div class="flex items-center justify-between rounded-xl bg-surface-container-low p-space-sm">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-lowest px-2.5 py-1 text-label-sm font-label-sm font-bold text-on-surface"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $sector?->color ?? '#241442' }}" aria-hidden="true"></span>{{ $sector?->code }}</span>
                        <span class="text-body-md font-body-md text-on-surface">{{ $sector?->name }}</span>
                    </div>
                    @if ($item?->listing?->seatInfo())
                        <p class="text-label-md font-label-md text-on-surface-variant">{{ $item->listing->seatInfo() }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 text-label-sm font-label-sm text-on-surface-variant">
                        <span class="inline-flex items-center gap-1 text-emerald-brand-text"><span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' 1;">verified</span>{{ __('event.seller_verified') }}</span>
                        <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">bolt</span>{{ __('event.delivery_instant') }}</span>
                    </div>

                    {{-- Coupon --}}
                    <div class="flex flex-col gap-space-xs rounded-xl bg-surface-container-low p-space-sm">
                        @if ($o->coupon_code)
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1 text-label-md font-label-md font-bold text-emerald-brand-text">
                                    <span class="material-symbols-outlined text-[16px]">sell</span>{{ __('checkout.coupon_applied', ['code' => $o->coupon_code]) }}
                                </span>
                                <button type="button" wire:click="removeCoupon" class="text-label-sm font-label-sm font-semibold text-on-surface-variant transition-colors hover:text-error">{{ __('checkout.coupon_remove') }}</button>
                            </div>
                            <span class="text-label-sm font-label-sm text-emerald-brand-text">{{ __('checkout.coupon_saved', ['amount' => $o->discount()->format($locale)]) }}</span>
                        @else
                            <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('checkout.coupon_label') }}</label>
                            <div class="flex items-center gap-2">
                                <input wire:model="coupon" wire:keydown.enter.prevent="applyCoupon" type="text" placeholder="{{ __('checkout.coupon_placeholder') }}"
                                       class="h-10 min-w-0 flex-1 rounded-lg bg-surface-container-lowest px-3 text-body-md font-body-md text-on-surface focus:ring-2 focus:ring-primary-container focus:outline-none">
                                <button type="button" wire:click="applyCoupon" wire:loading.attr="disabled" wire:target="applyCoupon"
                                        class="h-10 shrink-0 rounded-lg bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary transition-colors hover:bg-primary">{{ __('checkout.coupon_apply') }}</button>
                            </div>
                            @if ($couponError)
                                <p class="text-label-sm font-label-sm text-error">{{ $couponError }}</p>
                            @endif
                        @endif
                    </div>

                    <dl class="flex flex-col gap-2 pt-space-xs text-body-md font-body-md">
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.subtotal') }} ({{ $item?->quantity }}×)</dt><dd class="font-semibold text-on-surface">{{ $o->subtotal()->format($locale) }}</dd></div>
                        @if ($o->discount_minor > 0)
                            <div class="flex items-center justify-between text-emerald-brand-text"><dt class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">sell</span>{{ __('checkout.discount') }}</dt><dd class="font-semibold">−{{ $o->discount()->format($locale) }}</dd></div>
                        @endif
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.service_fee') }}</dt><dd class="font-semibold text-on-surface">{{ $fee->format($locale) }}</dd></div>
                        <div class="flex items-center justify-between text-on-surface-variant"><dt>{{ __('checkout.vat') }}</dt><dd class="font-semibold text-on-surface">{{ $o->vat()->format($locale) }}</dd></div>
                    </dl>
                    <div class="my-1 border-t border-dashed border-outline-variant/60"></div>
                    <div class="flex items-baseline justify-between">
                        <div class="flex flex-col">
                            <span class="text-title-md font-title-md font-bold text-primary">{{ __('checkout.total') }}</span>
                            <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('checkout.total_note') }}</span>
                        </div>
                        <span class="text-headline-md font-headline-md font-bold text-orange-brand-text">{{ $o->total()->format($locale) }}</span>
                    </div>
                    <div class="pt-space-sm"><x-guarantee-badge size="sm" /></div>
                </div>
            </div>

            {{-- Support --}}
            <a href="{{ route('contact') }}" wire:navigate class="flex items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm transition-shadow hover:shadow-md">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                    <span class="material-symbols-outlined text-[22px]">support_agent</span>
                </span>
                <div class="flex flex-col">
                    <span class="text-label-md font-label-md font-bold text-on-surface">{{ __('checkout.support_title') }}</span>
                    <span class="text-label-sm font-label-sm text-on-surface-variant">{{ __('checkout.support_desc') }}</span>
                </div>
            </a>
        </aside>
    </div>

    {{-- Buyer protection (held escrow) --}}
    <section class="flex items-start gap-space-md rounded-2xl border border-tertiary-container/60 bg-tertiary-container/25 p-space-lg">
        <span class="material-symbols-outlined text-[26px] text-emerald-brand-text" style="font-variation-settings:'FILL' 1;">verified_user</span>
        <div class="flex flex-col gap-1">
            <h2 class="text-title-md font-title-md font-bold text-primary-container">{{ __('event.escrow_title') }}</h2>
            <p class="max-w-3xl text-body-md font-body-md text-on-surface-variant">{{ __('event.escrow_desc') }}</p>
        </div>
    </section>
</div>

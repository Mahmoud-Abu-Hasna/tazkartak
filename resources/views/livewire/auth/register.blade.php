{{-- Register — adapted from the Stitch design; identity-verification banner/hints and social sign-in removed per scope. --}}
@php($dial = app(\App\Services\CountryContext::class)->current()?->dial_code)
<div class="relative flex w-full flex-col overflow-hidden py-space-xl" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Ambient backdrop --}}
    <div class="pointer-events-none absolute -top-32 right-1/4 -z-10 h-96 w-96 rounded-full bg-surface-container-high/60 blur-3xl"></div>
    <div class="pointer-events-none absolute top-1/2 -left-20 -z-10 h-[420px] w-[420px] rounded-full bg-secondary-fixed/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 right-10 -z-10 h-80 w-80 rounded-full bg-primary-fixed/40 blur-2xl"></div>

    <div class="mx-auto grid w-full max-w-5xl grid-cols-1 items-start gap-space-xl lg:grid-cols-12">
        {{-- Trust showcase (right in RTL) --}}
        <div class="flex flex-col gap-space-lg lg:col-span-5 lg:sticky lg:top-24">
            <div class="flex flex-col gap-space-sm">
                <div class="inline-flex w-fit items-center gap-space-xs rounded-full bg-secondary-container/10 px-3.5 py-1.5 text-secondary-container">
                    <span class="material-symbols-outlined text-[18px]">verified_user</span>
                    <span class="text-label-md font-label-md font-bold">{{ __('auth.register.showcase_badge') }}</span>
                </div>
                <h1 class="text-display-hero font-display-hero leading-tight text-primary-container">{{ __('auth.register.showcase_title') }}</h1>
                <p class="text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('auth.register.showcase_desc') }}</p>
            </div>

            <div class="flex flex-col gap-space-sm pt-space-xs">
                @foreach (['verified' => 'feature1', 'shield_lock' => 'feature2', 'bolt' => 'feature3'] as $icon => $key)
                    <div class="flex items-start gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm transition-all hover:shadow-md">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary-container/10 text-primary-container">
                            <span class="material-symbols-outlined text-[24px]">{{ $icon }}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-title-md font-title-md font-bold text-primary-container">{{ __("auth.register.{$key}_title") }}</span>
                            <span class="text-body-md font-body-md text-on-surface-variant">{{ __("auth.register.{$key}_desc") }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between rounded-xl bg-primary-container p-space-md text-on-primary shadow-sm">
                <div class="flex items-center gap-space-sm">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-on-primary/10 text-secondary-container">
                        <span class="material-symbols-outlined text-[22px]">confirmation_number</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-label-sm font-label-sm uppercase text-surface-dim">{{ __('auth.register.counter_label') }}</span>
                        <span class="text-headline-sm font-headline-sm font-bold text-on-primary">{{ __('auth.register.counter_value') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Registration form (left in RTL) --}}
        <div class="flex flex-col gap-space-lg rounded-xl bg-surface-container-lowest p-space-lg shadow-xl sm:p-space-xl lg:col-span-7">
            <div class="flex flex-col gap-space-xs text-start">
                <h2 class="text-headline-lg font-headline-lg font-bold text-primary-container">{{ __('auth.register.heading') }}</h2>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('auth.register.subtitle') }}</p>
            </div>

            <form wire:submit="register" class="flex flex-col gap-space-md"
                  x-data="{ pw:'', show1:false, show2:false,
                           get len(){ return this.pw.length >= 8 },
                           get mix(){ return /[0-9]/.test(this.pw) && /[A-Za-zء-ي]/.test(this.pw) },
                           get special(){ return /[^A-Za-z0-9ء-ي]/.test(this.pw) },
                           get score(){ let s=0; if(this.len)s++; if(this.mix)s++; if(this.special)s++; if(this.pw.length>=12)s++; return s } }">
                {{-- Name + phone --}}
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-title-md font-title-md font-semibold text-primary-container" for="name">{{ __('auth.fields.name') }}</label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[22px] text-outline">badge</span>
                            <input wire:model="name" id="name" type="text" autocomplete="name" placeholder="{{ __('auth.fields.name_placeholder') }}"
                                   class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-4 text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('name') ring-2 ring-error @enderror">
                        </div>
                        @error('name') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-space-xs">
                        <label class="flex items-center justify-between text-title-md font-title-md font-semibold text-primary-container" for="phone">
                            <span>{{ __('auth.fields.phone') }}</span>
                            <span class="text-label-sm font-label-sm text-on-tertiary-fixed-variant">{{ __('auth.fields.phone_hint') }}</span>
                        </label>
                        <div class="relative flex items-center" dir="ltr">
                            <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline">smartphone</span>
                            @if ($dial)
                                <span class="pointer-events-none absolute left-10 text-title-md font-title-md font-bold text-on-surface">{{ $dial }}</span>
                            @endif
                            <input wire:model="phone" id="phone" type="tel" autocomplete="tel"
                                   class="h-12 w-full rounded-xl bg-surface-container-low {{ $dial ? 'pl-24' : 'pl-11' }} pr-4 text-left text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('phone') ring-2 ring-error @enderror">
                        </div>
                        @error('phone') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Email --}}
                <div class="flex flex-col gap-space-xs">
                    <label class="flex items-center justify-between text-title-md font-title-md font-semibold text-primary-container" for="email">
                        <span>{{ __('auth.fields.email') }}</span>
                        <span class="text-label-sm font-label-sm text-outline">{{ __('auth.fields.email_hint') }}</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[22px] text-outline">mail</span>
                        <input wire:model="email" id="email" type="email" autocomplete="email" placeholder="name@example.com"
                               class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-4 text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                    </div>
                    @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                {{-- Password + confirm --}}
                <div class="grid grid-cols-1 gap-space-md md:grid-cols-2">
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-title-md font-title-md font-semibold text-primary-container" for="password">{{ __('auth.fields.password') }}</label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[22px] text-outline">lock</span>
                            <input wire:model="password" x-on:input="pw = $event.target.value" id="password" :type="show1 ? 'text' : 'password'" autocomplete="new-password" placeholder="{{ __('auth.fields.password_placeholder') }}"
                                   class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-11 text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('password') ring-2 ring-error @enderror">
                            <button type="button" @click="show1 = !show1" class="absolute end-3 top-1/2 -translate-y-1/2 p-1 text-outline hover:text-on-surface">
                                <span class="material-symbols-outlined text-[20px]" x-text="show1 ? 'visibility_off' : 'visibility'">visibility</span>
                            </button>
                        </div>
                        @error('password') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-col gap-space-xs">
                        <label class="text-title-md font-title-md font-semibold text-primary-container" for="password_confirmation">{{ __('auth.fields.password_confirmation') }}</label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[22px] text-outline">lock_reset</span>
                            <input wire:model="password_confirmation" id="password_confirmation" :type="show2 ? 'text' : 'password'" autocomplete="new-password" placeholder="{{ __('auth.fields.password_placeholder') }}"
                                   class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-11 text-body-md font-body-md text-on-surface transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                            <button type="button" @click="show2 = !show2" class="absolute end-3 top-1/2 -translate-y-1/2 p-1 text-outline hover:text-on-surface">
                                <span class="material-symbols-outlined text-[20px]" x-text="show2 ? 'visibility_off' : 'visibility'">visibility</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Password strength meter --}}
                <div class="flex flex-col gap-space-xs rounded-xl bg-surface-container-low p-space-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-label-md font-label-md font-medium text-on-surface-variant">{{ __('auth.register.strength') }}</span>
                        <span class="text-label-md font-label-md font-bold"
                              :class="{ 'text-on-surface-variant': score===0, 'text-error': score===1, 'text-orange-brand-text': score===2, 'text-on-tertiary-fixed-variant': score===3, 'text-emerald-brand-text': score>=4 }"
                              x-text="score===0 ? '{{ __('auth.register.strength_none') }}' : (score===1 ? '{{ __('auth.register.strength_weak') }}' : (score===2 ? '{{ __('auth.register.strength_medium') }}' : (score===3 ? '{{ __('auth.register.strength_good') }}' : '{{ __('auth.register.strength_excellent') }}')))">{{ __('auth.register.strength_none') }}</span>
                    </div>
                    <div class="grid h-1.5 w-full grid-cols-4 gap-1.5 overflow-hidden rounded-full bg-surface-variant">
                        <template x-for="i in 4" :key="i">
                            <div class="h-full rounded-full transition-all"
                                 :class="i <= score ? (score===1 ? 'bg-error' : (score===2 ? 'bg-secondary-container' : (score===3 ? 'bg-tertiary-fixed-dim' : 'bg-on-tertiary-container'))) : 'bg-transparent'"></div>
                        </template>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 pt-1 text-label-sm font-label-sm">
                        <span class="flex items-center gap-1" :class="len ? 'text-on-tertiary-fixed-variant font-semibold' : 'text-on-surface-variant'">
                            <span class="material-symbols-outlined text-[14px]" x-text="len ? 'check_circle' : 'radio_button_unchecked'">radio_button_unchecked</span>{{ __('auth.register.rule_len') }}
                        </span>
                        <span class="flex items-center gap-1" :class="mix ? 'text-on-tertiary-fixed-variant font-semibold' : 'text-on-surface-variant'">
                            <span class="material-symbols-outlined text-[14px]" x-text="mix ? 'check_circle' : 'radio_button_unchecked'">radio_button_unchecked</span>{{ __('auth.register.rule_mix') }}
                        </span>
                        <span class="flex items-center gap-1" :class="special ? 'text-on-tertiary-fixed-variant font-semibold' : 'text-on-surface-variant'">
                            <span class="material-symbols-outlined text-[14px]" x-text="special ? 'check_circle' : 'radio_button_unchecked'">radio_button_unchecked</span>{{ __('auth.register.rule_special') }}
                        </span>
                    </div>
                </div>

                {{-- Consent --}}
                <div class="flex flex-col gap-space-sm pt-space-xs">
                    <label class="flex cursor-pointer select-none items-start gap-space-sm">
                        <x-form.checkbox wire:model="agree" wrapperClass="mt-1" />
                        <span class="text-body-md font-body-md leading-normal text-on-surface">
                            {{ __('auth.register.terms_prefix') }}
                            <a href="#" class="font-semibold text-orange-brand-text hover:underline">{{ __('auth.register.terms_link') }}</a>،
                            <a href="#" class="font-semibold text-orange-brand-text hover:underline">{{ __('auth.register.privacy_link') }}</a>
                            {{ __('auth.register.terms_join') }}
                            <a href="#" class="font-semibold text-orange-brand-text hover:underline">{{ __('auth.register.guarantee_link') }}</a>.
                        </span>
                    </label>
                    @error('agree') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror

                    <label class="flex cursor-pointer select-none items-start gap-space-sm">
                        <x-form.checkbox wire:model="become_seller" wrapperClass="mt-1" />
                        <span class="text-body-md font-body-md leading-normal text-on-surface-variant">
                            {{ __('auth.register.become_seller') }}
                            <span class="block text-label-sm font-label-sm text-outline">{{ __('auth.register.become_seller_hint') }}</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer select-none items-start gap-space-sm">
                        <x-form.checkbox wire:model="promotions" wrapperClass="mt-1" />
                        <span class="text-body-md font-body-md leading-normal text-on-surface-variant">{{ __('auth.register.promotions') }}</span>
                    </label>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="register"
                        class="mt-space-xs flex h-14 w-full items-center justify-center gap-space-sm rounded-xl bg-orange-brand-cta text-title-md font-title-md font-bold text-on-secondary shadow-md transition-all hover:bg-secondary active:scale-[0.98] disabled:opacity-60">
                    <span wire:loading.remove wire:target="register">{{ __('auth.register.submit') }}</span>
                    <span wire:loading wire:target="register">…</span>
                    <span class="material-symbols-outlined text-[22px] rtl:-scale-x-100" wire:loading.remove wire:target="register">arrow_forward</span>
                </button>
            </form>

            <div class="flex items-center justify-center gap-space-xs rounded-xl bg-surface-container-low/50 py-space-sm text-center">
                <span class="text-body-md font-body-md text-on-surface-variant">{{ __('auth.register.have_account') }}</span>
                <a href="{{ route('login') }}" wire:navigate class="inline-flex items-center gap-0.5 text-title-md font-title-md font-bold text-orange-brand-text hover:underline">
                    <span>{{ __('auth.register.login_link') }}</span>
                    <span class="material-symbols-outlined text-[18px] rtl:-scale-x-100">chevron_right</span>
                </a>
            </div>
        </div>
    </div>
</div>

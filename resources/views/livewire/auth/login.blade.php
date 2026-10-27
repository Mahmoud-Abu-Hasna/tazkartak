{{-- Login — adapted from the Stitch design; identity-verification + social sign-in removed per scope. --}}
<div class="relative flex w-full flex-col items-center overflow-hidden py-space-xl" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Ambient backdrop --}}
    <div class="pointer-events-none absolute -top-32 right-1/4 -z-10 h-96 w-96 rounded-full bg-primary-fixed-dim/20 blur-3xl"></div>
    <div class="pointer-events-none absolute top-1/2 -left-20 -z-10 h-80 w-80 rounded-full bg-secondary-fixed/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 right-10 -z-10 h-72 w-72 rounded-full bg-tertiary-fixed/15 blur-2xl"></div>

    <div class="mx-auto w-full max-w-xl">
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-[0_12px_40px_-6px_rgba(36,20,66,0.08)] sm:p-space-xl">
            {{-- Header --}}
            <div class="mb-space-lg flex flex-col items-center text-center">
                <div class="mb-space-sm flex h-14 w-14 items-center justify-center rounded-xl bg-primary-container shadow-sm">
                    <span class="material-symbols-outlined text-[30px] text-secondary-container" style="font-variation-settings:'FILL' 1;">lock_open</span>
                </div>
                <div class="mb-space-xs inline-flex items-center gap-space-xs rounded-full bg-surface-container-high px-space-md py-1 text-label-md font-label-md text-primary-container">
                    <span class="material-symbols-outlined text-[16px] text-secondary-container" style="font-variation-settings:'FILL' 1;">shield</span>
                    <span>{{ __('auth.login.badge') }}</span>
                </div>
                <h1 class="text-headline-md font-headline-md font-bold tracking-tight text-primary">{{ __('auth.login.heading') }}</h1>
                <p class="mt-1 max-w-sm text-body-md font-body-md text-on-surface-variant">{{ __('auth.login.subtitle') }}</p>
            </div>

            {{-- Session status (e.g. after password reset) --}}
            @if (session('status'))
                <div class="mb-space-md rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <form wire:submit="authenticate" class="flex flex-col gap-space-md" x-data="{ show: false }">
                {{-- Email or phone --}}
                <div class="flex flex-col gap-space-xs">
                    <label class="text-right text-label-md font-label-md font-semibold text-on-surface" for="login">{{ __('auth.fields.login') }}</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute right-3.5 text-[20px] text-outline">person</span>
                        <input wire:model="login" id="login" type="text" autocomplete="username" autofocus dir="rtl"
                               placeholder="{{ __('auth.fields.login_placeholder') }}"
                               class="h-12 w-full rounded-xl bg-surface-container-low pr-11 pl-4 text-body-md font-body-md text-on-surface shadow-inner transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('login') ring-2 ring-error @enderror">
                    </div>
                    @error('login') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                {{-- Password --}}
                <div class="flex flex-col gap-space-xs">
                    <div class="flex items-center justify-between">
                        <label class="text-right text-label-md font-label-md font-semibold text-on-surface" for="password">{{ __('auth.fields.password') }}</label>
                        <a href="{{ route('password.request') }}" wire:navigate class="text-label-md font-label-md font-semibold text-secondary-container transition-colors hover:text-secondary">{{ __('auth.login.forgot') }}</a>
                    </div>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute right-3.5 text-[20px] text-outline">lock</span>
                        <input wire:model="password" id="password" :type="show ? 'text' : 'password'" autocomplete="current-password" dir="rtl"
                               placeholder="{{ __('auth.fields.password_placeholder') }}"
                               class="h-12 w-full rounded-xl bg-surface-container-low pr-11 pl-11 text-body-md font-body-md text-on-surface shadow-inner transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('password') ring-2 ring-error @enderror">
                        <button type="button" @click="show = !show" aria-label="{{ __('auth.fields.show_password') }}"
                                class="absolute left-3 flex items-center justify-center p-1 text-outline transition-colors hover:text-on-surface">
                            <span class="material-symbols-outlined text-[20px]" x-text="show ? 'visibility' : 'visibility_off'">visibility_off</span>
                        </button>
                    </div>
                    @error('password') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                {{-- Remember + encrypted session --}}
                <div class="flex items-center justify-between pt-space-xs">
                    <label class="flex cursor-pointer select-none items-center gap-space-xs">
                        <input wire:model="remember" type="checkbox" class="h-4 w-4 rounded border-0 bg-surface-container-low text-secondary-container accent-secondary-container">
                        <span class="text-body-md font-body-md text-on-surface-variant">{{ __('auth.login.remember') }}</span>
                    </label>
                    <div class="flex items-center gap-1 text-label-sm font-label-sm text-on-tertiary-fixed-variant">
                        <span class="material-symbols-outlined text-[14px]">lock</span>
                        <span>{{ __('auth.login.encrypted') }}</span>
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="authenticate"
                        class="mt-space-xs flex h-13 w-full cursor-pointer items-center justify-center gap-space-sm rounded-xl bg-secondary-container px-space-lg py-3 text-title-md font-title-md font-bold text-on-secondary shadow-[0_8px_20px_rgba(254,107,0,0.28)] transition-all hover:bg-secondary hover:shadow-[0_12px_28px_rgba(254,107,0,0.38)] active:scale-[0.99] disabled:opacity-60">
                    <span wire:loading.remove wire:target="authenticate">{{ __('auth.login.submit') }}</span>
                    <span wire:loading wire:target="authenticate">…</span>
                    <span class="material-symbols-outlined text-[20px] -scale-x-100" wire:loading.remove wire:target="authenticate">arrow_forward</span>
                </button>
            </form>

            {{-- Create account --}}
            <div class="mt-space-lg rounded-xl bg-surface-container-low/60 p-space-md text-center">
                <p class="text-body-md font-body-md text-on-surface-variant">
                    {{ __('auth.login.no_account') }}
                    <a href="{{ route('register') }}" wire:navigate class="mr-1 inline-flex items-center gap-1 text-title-md font-title-md font-bold text-primary-container hover:underline">
                        <span>{{ __('auth.login.register_link') }}</span>
                        <span class="material-symbols-outlined text-[16px] -scale-x-100">arrow_forward</span>
                    </a>
                </p>
            </div>
        </div>

        {{-- Trust footer --}}
        <div class="mt-space-md flex flex-col items-center justify-between gap-space-sm px-space-md text-center sm:flex-row sm:text-right">
            <div class="flex items-center gap-space-xs rounded-full bg-surface-container-lowest/80 px-space-md py-1.5 text-label-md font-label-md text-on-tertiary-fixed-variant shadow-sm">
                <span class="material-symbols-outlined text-[16px] text-on-tertiary-fixed-variant" style="font-variation-settings:'FILL' 1;">verified_user</span>
                <span>{{ __('auth.login.trust') }}</span>
            </div>
            <div class="flex items-center gap-space-sm text-label-sm font-label-sm text-outline">
                <a href="#" class="transition-colors hover:text-on-surface">{{ __('auth.login.help') }}</a>
                <span>•</span>
                <a href="#" class="transition-colors hover:text-on-surface">{{ __('auth.login.privacy') }}</a>
            </div>
        </div>
    </div>
</div>

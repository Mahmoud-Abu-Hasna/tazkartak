<div class="relative flex w-full flex-col items-center overflow-hidden py-space-xl">
    <div class="pointer-events-none absolute -top-32 right-1/4 -z-10 h-96 w-96 rounded-full bg-primary-fixed-dim/20 blur-3xl"></div>
    <div class="pointer-events-none absolute top-1/2 -left-20 -z-10 h-80 w-80 rounded-full bg-secondary-fixed/25 blur-3xl"></div>

    <div class="mx-auto w-full max-w-md">
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-[0_12px_40px_-6px_rgba(36,20,66,0.08)] sm:p-space-xl">
            <div class="mb-space-lg flex flex-col items-center text-center">
                <div class="mb-space-sm flex h-14 w-14 items-center justify-center rounded-xl bg-primary-container shadow-sm">
                    <span class="material-symbols-outlined text-[30px] text-secondary-container" style="font-variation-settings:'FILL' 1;">lock_reset</span>
                </div>
                <div class="mb-space-xs inline-flex items-center gap-space-xs rounded-full bg-surface-container-high px-space-md py-1 text-label-md font-label-md text-primary-container">
                    <span class="material-symbols-outlined text-[16px] text-secondary-container" style="font-variation-settings:'FILL' 1;">shield</span>
                    <span>{{ __('auth.forgot.badge') }}</span>
                </div>
                <h1 class="text-headline-md font-headline-md font-bold tracking-tight text-primary">{{ __('auth.forgot.title') }}</h1>
                <p class="mt-1 max-w-sm text-body-md font-body-md text-on-surface-variant">{{ __('auth.forgot.subtitle') }}</p>
            </div>

            @if (session('status'))
                <div class="mb-space-md flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined text-[18px]">mark_email_read</span>
                    {{ session('status') }}
                </div>
            @endif

            <form wire:submit="sendResetLink" class="flex flex-col gap-space-md">
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="email">{{ __('auth.fields.email') }}</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline">mail</span>
                        <input wire:model="email" id="email" type="email" autocomplete="email" autofocus placeholder="name@example.com"
                               class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-4 text-body-md font-body-md text-on-surface shadow-inner transition-all placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                    </div>
                    @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="sendResetLink"
                        class="flex h-13 w-full items-center justify-center gap-space-sm rounded-xl bg-secondary-container px-space-lg py-3 text-title-md font-title-md font-bold text-on-secondary shadow-[0_8px_20px_rgba(254,107,0,0.28)] transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                    <span wire:loading.remove wire:target="sendResetLink">{{ __('auth.forgot.submit') }}</span>
                    <span wire:loading wire:target="sendResetLink">…</span>
                </button>
            </form>

            <div class="mt-space-lg text-center">
                <a href="{{ route('login') }}" wire:navigate class="inline-flex items-center gap-1 text-label-md font-label-md font-semibold text-primary-container hover:underline">
                    <span class="material-symbols-outlined text-[16px] rtl:-scale-x-100">arrow_back</span>
                    {{ __('auth.forgot.back_to_login') }}
                </a>
            </div>
        </div>
    </div>
</div>

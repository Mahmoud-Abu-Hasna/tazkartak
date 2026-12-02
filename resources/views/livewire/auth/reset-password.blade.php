<div class="relative flex w-full flex-col items-center overflow-hidden py-space-xl">
    <div class="pointer-events-none absolute -top-32 right-1/4 -z-10 h-96 w-96 rounded-full bg-primary-fixed-dim/20 blur-3xl"></div>
    <div class="pointer-events-none absolute top-1/2 -left-20 -z-10 h-80 w-80 rounded-full bg-secondary-fixed/25 blur-3xl"></div>

    <div class="mx-auto w-full max-w-md">
        <div class="rounded-xl bg-surface-container-lowest p-space-lg shadow-[0_12px_40px_-6px_rgba(36,20,66,0.08)] sm:p-space-xl">
            <div class="mb-space-lg flex flex-col items-center text-center">
                <div class="mb-space-sm flex h-14 w-14 items-center justify-center rounded-xl bg-primary-container shadow-sm">
                    <span class="material-symbols-outlined text-[30px] text-secondary-container" style="font-variation-settings:'FILL' 1;">password</span>
                </div>
                <h1 class="text-headline-md font-headline-md font-bold tracking-tight text-primary">{{ __('auth.reset.title') }}</h1>
                <p class="mt-1 max-w-sm text-body-md font-body-md text-on-surface-variant">{{ __('auth.reset.subtitle') }}</p>
            </div>

            <form wire:submit="resetPassword" class="flex flex-col gap-space-md" x-data="{ show:false }">
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="email">{{ __('auth.fields.email') }}</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline">mail</span>
                        <input wire:model="email" id="email" type="email" autocomplete="email"
                               class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-4 text-body-md font-body-md text-on-surface shadow-inner transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('email') ring-2 ring-error @enderror">
                    </div>
                    @error('email') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="password">{{ __('auth.fields.password') }}</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline">lock</span>
                        <input wire:model="password" id="password" :type="show ? 'text' : 'password'" autocomplete="new-password" placeholder="{{ __('auth.fields.password_placeholder') }}"
                               class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-11 text-body-md font-body-md text-on-surface shadow-inner transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('password') ring-2 ring-error @enderror">
                        <button type="button" @click="show = !show" class="absolute end-3 top-1/2 -translate-y-1/2 p-1 text-outline hover:text-on-surface">
                            <span class="material-symbols-outlined text-[20px]" x-text="show ? 'visibility' : 'visibility_off'">visibility_off</span>
                        </button>
                    </div>
                    @error('password') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface" for="password_confirmation">{{ __('auth.fields.password_confirmation') }}</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline">lock_reset</span>
                        <input wire:model="password_confirmation" id="password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password" placeholder="{{ __('auth.fields.password_placeholder') }}"
                               class="h-12 w-full rounded-xl bg-surface-container-low ps-11 pe-4 text-body-md font-body-md text-on-surface shadow-inner transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="resetPassword"
                        class="mt-space-xs flex h-13 w-full items-center justify-center gap-space-sm rounded-xl bg-secondary-container px-space-lg py-3 text-title-md font-title-md font-bold text-on-secondary shadow-[0_8px_20px_rgba(254,107,0,0.28)] transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                    <span wire:loading.remove wire:target="resetPassword">{{ __('auth.reset.submit') }}</span>
                    <span wire:loading wire:target="resetPassword">…</span>
                </button>
            </form>
        </div>
    </div>
</div>

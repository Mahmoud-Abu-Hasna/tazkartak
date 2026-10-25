<div class="relative flex w-full flex-col items-center overflow-hidden py-space-xl">
    <div class="pointer-events-none absolute -top-32 right-1/4 -z-10 h-96 w-96 rounded-full bg-primary-fixed-dim/20 blur-3xl"></div>

    <div class="mx-auto w-full max-w-md">
        <div class="rounded-xl bg-surface-container-lowest p-space-lg text-center shadow-[0_12px_40px_-6px_rgba(36,20,66,0.08)] sm:p-space-xl">
            <div class="mx-auto mb-space-sm flex h-14 w-14 items-center justify-center rounded-xl bg-primary-container shadow-sm">
                <span class="material-symbols-outlined text-[30px] text-secondary-container" style="font-variation-settings:'FILL' 1;">mark_email_unread</span>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold tracking-tight text-primary">{{ __('auth.verify.title') }}</h1>
            <p class="mt-space-sm text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __('auth.verify.intro') }}</p>

            @if (session('status'))
                <div class="mt-space-md flex items-center justify-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    {{ session('status') }}
                </div>
            @endif

            <div class="mt-space-lg flex flex-col gap-space-sm">
                <button wire:click="sendVerification" wire:loading.attr="disabled" wire:target="sendVerification"
                        class="flex h-12 w-full items-center justify-center gap-space-sm rounded-xl bg-secondary-container text-title-md font-title-md font-bold text-on-secondary shadow-sm transition-all hover:bg-secondary active:scale-[0.99] disabled:opacity-60">
                    <span class="material-symbols-outlined text-[20px]">send</span>
                    {{ __('auth.verify.resend') }}
                </button>
                <button wire:click="logout"
                        class="flex h-12 w-full items-center justify-center gap-space-sm rounded-xl bg-surface-container text-title-md font-title-md font-semibold text-primary transition-colors hover:bg-surface-container-high">
                    <span class="material-symbols-outlined text-[20px]">logout</span>
                    {{ __('auth.verify.logout') }}
                </button>
            </div>

            <p class="mt-space-md text-label-sm font-label-sm text-on-surface-variant">{{ __('auth.verify.check_spam') }}</p>
        </div>
    </div>
</div>

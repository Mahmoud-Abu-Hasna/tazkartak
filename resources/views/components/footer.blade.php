{{-- Unified footer — present on every screen (handoff-brief.md rule). --}}
<footer class="mt-16 bg-indigo-brand text-white/90">
    {{-- 1. Promo: app download --}}
    <div class="border-b border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 md:flex-row">
            <div>
                <p class="text-lg font-bold text-white">{{ __('layout.footer.app_download') }}</p>
                <p class="text-sm text-white/70">{{ __('layout.footer.app_download_hint') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="grid h-20 w-20 place-items-center rounded-card bg-white/10 text-xs">QR</div>
                <div class="flex flex-col gap-2">
                    <span class="rounded-element bg-white/10 px-4 py-2 text-sm">App Store</span>
                    <span class="rounded-element bg-white/10 px-4 py-2 text-sm">Google Play</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Four columns --}}
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-10 md:grid-cols-4">
        <div>
            <h3 class="mb-3 font-semibold text-white">{{ __('layout.footer.col_support') }}</h3>
        </div>
        <div>
            <h3 class="mb-3 font-semibold text-white">{{ __('layout.footer.col_trust') }}</h3>
        </div>
        <div>
            <h3 class="mb-3 font-semibold text-white">{{ __('layout.footer.col_explore') }}</h3>
        </div>
        <div>
            <div class="mb-3 flex items-center gap-2 text-lg font-bold text-white">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-element bg-orange-brand text-sm">ت</span>
                {{ __('layout.brand') }}
            </div>
            <span class="mb-2 inline-block rounded-element bg-emerald-brand/90 px-3 py-1 text-xs font-semibold text-white">
                {{ __('layout.footer.badge_cr') }}
            </span>
            <span class="inline-block rounded-element bg-emerald-brand/90 px-3 py-1 text-xs font-semibold text-white">
                {{ __('layout.footer.badge_license') }}
            </span>
        </div>
    </div>

    {{-- 3. Dark bottom bar: payment icons + copyright --}}
    <div class="bg-indigo-brand-900">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-4 text-sm md:flex-row">
            <div class="flex items-center gap-2 text-white/70">
                <span>{{ __('layout.footer.payments') }}:</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">mada</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">Visa</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">Mastercard</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">Apple&nbsp;Pay</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">tabby</span>
                <span class="rounded bg-white/10 px-2 py-1 text-xs">tamara</span>
            </div>
            <p class="text-white/60">{{ __('layout.footer.copyright') }}</p>
        </div>
    </div>
</footer>

@php($locale = app()->getLocale())
{{-- Unified footer — present on every screen (handoff-brief rule), adapted from the Stitch design. --}}
<footer class="w-full bg-surface-container-lowest pt-space-xl">
    {{-- App-download promo card --}}
    <div class="mx-auto max-w-7xl px-margin-mobile pb-space-lg md:px-margin">
        <div class="relative overflow-hidden rounded-2xl bg-primary-container p-space-lg text-on-primary shadow-xl sm:p-space-xl">
            <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-secondary-container/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-1/4 h-80 w-80 rounded-full bg-surface-variant/10 blur-3xl"></div>
            <div class="relative z-10 grid grid-cols-1 items-center gap-space-lg lg:grid-cols-12">
                <div class="flex flex-col gap-space-sm lg:col-span-8">
                    <div class="inline-flex w-fit items-center gap-space-xs rounded-full bg-surface-container-lowest/10 px-3 py-1 text-label-md font-label-md font-bold text-secondary-fixed">
                        <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                        <span>{{ __('layout.footer.app_download') }}</span>
                    </div>
                    <h2 class="text-headline-md font-headline-md font-bold text-on-primary">{{ __('layout.footer.promo_title') }}</h2>
                    <p class="max-w-xl text-body-md font-body-md leading-relaxed text-surface-variant">{{ __('layout.footer.promo_desc') }}</p>
                    <div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
                        <a href="#" class="flex h-12 items-center gap-space-xs rounded-xl bg-surface-container-lowest px-space-md text-title-md font-title-md font-bold text-primary-container shadow-md transition-all hover:bg-surface-variant active:scale-95">
                            <span class="material-symbols-outlined text-[22px]">phone_iphone</span><span>{{ __('layout.footer.app_store') }}</span>
                        </a>
                        <a href="#" class="flex h-12 items-center gap-space-xs rounded-xl border border-surface-variant/30 bg-on-primary/10 px-space-md text-title-md font-title-md font-bold text-on-primary transition-all hover:bg-on-primary/20 active:scale-95">
                            <span class="material-symbols-outlined text-[22px]">android</span><span>{{ __('layout.footer.google_play') }}</span>
                        </a>
                    </div>
                </div>
                <div class="flex items-center justify-center lg:col-span-4 lg:justify-end">
                    <div class="flex flex-col items-center gap-space-xs rounded-xl bg-surface-container-lowest p-space-sm text-primary-container shadow-md">
                        <div class="flex h-28 w-28 items-center justify-center rounded-lg bg-surface-container-low p-1.5">
                            <span class="material-symbols-outlined text-[90px] text-primary-container">qr_code_2</span>
                        </div>
                        <span class="text-center text-label-sm font-label-sm font-bold text-on-surface-variant">{{ __('layout.footer.scan_qr') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 columns --}}
    <div class="mx-auto max-w-7xl border-t border-surface-variant/40 px-margin-mobile py-space-xl md:px-margin">
        <div class="grid grid-cols-1 gap-space-xl md:grid-cols-2 lg:grid-cols-4">
            {{-- Brand + licensing --}}
            <div class="flex flex-col gap-space-md">
                <div class="flex items-center gap-space-sm">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-container shadow-sm">
                        <span class="material-symbols-outlined text-[24px] text-secondary-container">confirmation_number</span>
                    </div>
                    <span class="text-headline-sm font-headline-sm font-bold text-primary-container">{{ __('layout.brand') }}</span>
                </div>
                <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __('layout.footer.brand_desc') }}</p>
                <div class="flex flex-col gap-space-xs pt-space-xs">
                    <div class="flex items-center gap-space-xs rounded-lg bg-surface-container-low p-2 text-label-sm font-label-sm text-on-surface-variant">
                        <span class="material-symbols-outlined text-[16px] text-on-tertiary-fixed-variant">verified</span>
                        <span>{{ __('layout.footer.badge_cr') }}</span>
                    </div>
                    <div class="flex items-center gap-space-xs rounded-lg bg-surface-container-low p-2 text-label-sm font-label-sm text-on-surface-variant">
                        <span class="material-symbols-outlined text-[16px] text-secondary-container">shield</span>
                        <span>{{ __('layout.footer.badge_license') }}</span>
                    </div>
                </div>
            </div>

            {{-- Explore events (from live categories) --}}
            <div class="flex flex-col gap-space-sm">
                <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('layout.footer.col_explore') }}</h3>
                @forelse ($ctxCategories as $category)
                    <a href="{{ route('category', $category->slug) }}" wire:navigate class="text-body-md font-body-md text-on-surface-variant transition-colors hover:text-secondary-container">{{ $category->name }}</a>
                @empty
                    <a href="{{ route('home') }}" wire:navigate class="text-body-md font-body-md text-on-surface-variant transition-colors hover:text-secondary-container">{{ __('layout.header.all_events') }}</a>
                @endforelse
            </div>

            {{-- Trust & safety --}}
            <div class="flex flex-col gap-space-sm">
                <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('layout.footer.col_trust') }}</h3>
                @foreach (['trust_how' => 'faq', 'trust_guarantee' => 'about', 'trust_seller' => 'about', 'trust_terms' => 'about', 'trust_privacy' => 'about'] as $key => $routeName)
                    <a href="{{ route($routeName) }}" wire:navigate class="text-body-md font-body-md text-on-surface-variant transition-colors hover:text-secondary-container">{{ __("layout.footer.$key") }}</a>
                @endforeach
            </div>

            {{-- Customer service --}}
            <div class="flex flex-col gap-space-sm">
                <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('layout.footer.col_support') }}</h3>
                <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __('layout.footer.support_desc') }}</p>
                <a href="tel:{{ preg_replace('/\s+/', '', __('layout.footer.support_phone')) }}" class="flex items-center gap-space-xs text-title-md font-title-md font-semibold text-primary-container transition-colors hover:text-secondary-container">
                    <span class="material-symbols-outlined text-[20px] text-secondary-container">support_agent</span>
                    <span dir="ltr">{{ __('layout.footer.support_phone') }}</span>
                </a>
                <a href="mailto:{{ __('layout.footer.support_email') }}" class="flex items-center gap-space-xs text-body-md font-body-md font-medium text-primary-container transition-colors hover:text-secondary-container">
                    <span class="material-symbols-outlined text-[18px] text-outline">mail</span>
                    <span dir="ltr">{{ __('layout.footer.support_email') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Bottom bar: payment methods + copyright --}}
    <div class="w-full border-t border-surface-variant/20 bg-primary-container py-space-md text-on-primary">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-space-md px-margin-mobile md:flex-row md:px-margin">
            <span class="text-body-md font-body-md text-surface-variant">{{ __('layout.footer.copyright', ['year' => now()->year]) }}</span>
            <div class="flex flex-wrap items-center justify-center gap-space-sm text-surface-variant">
                <span class="text-label-md font-label-md text-surface-dim">{{ __('layout.footer.payments') }}:</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    @forelse ($ctxPaymentMethods as $method)
                        <span class="rounded bg-surface-container-lowest/10 px-2 py-0.5 text-label-md font-label-md text-on-primary">{{ $method->name }}</span>
                    @empty
                        @foreach (['mada', 'Apple Pay', 'Visa', 'Mastercard'] as $pm)
                            <span class="rounded bg-surface-container-lowest/10 px-2 py-0.5 text-label-md font-label-md text-on-primary">{{ $pm }}</span>
                        @endforeach
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</footer>

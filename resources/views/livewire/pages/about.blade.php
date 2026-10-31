@php($locale = app()->getLocale())
<div dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="flex w-full flex-col gap-space-xl">
    {{-- Header band + tabs --}}
    <section class="rounded-3xl bg-surface-container-low p-space-lg md:p-space-xl">
        <nav aria-label="{{ __('pages.about.title') }}" class="mb-space-md flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
                <span class="material-symbols-outlined text-[16px]">home</span>
                <span>{{ __('pages.contact.breadcrumb_home') }}</span>
            </a>
            <span class="material-symbols-outlined text-[14px] text-outline rtl:rotate-180">chevron_right</span>
            <span class="font-bold text-primary">{{ __('pages.about.title') }}</span>
        </nav>

        <div class="flex max-w-3xl flex-col gap-space-sm">
            <span class="inline-flex w-fit items-center gap-space-xs rounded-full bg-tertiary-fixed px-3 py-1 text-label-md font-label-md font-bold text-on-tertiary-fixed">
                <span class="material-symbols-outlined text-[16px]">verified_user</span><span>{{ __('pages.about.badge') }}</span>
            </span>
            <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('pages.about.title') }}</h1>
            <p class="text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('pages.about.subtitle') }}</p>
        </div>

        <div class="mt-space-lg">
            <x-page-tabs current="about" />
        </div>
    </section>

    {{-- Pillars --}}
    <section class="flex flex-col gap-space-lg">
        <div class="flex flex-col justify-between gap-space-sm md:flex-row md:items-end">
            <div class="flex flex-col">
                <span class="mb-1 text-label-md font-label-md font-bold tracking-wider text-secondary">{{ __('pages.about.pillars_eyebrow') }}</span>
                <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('pages.about.pillars_title') }}</h2>
            </div>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('pages.about.pillars_sub') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-space-lg md:grid-cols-3">
            @foreach (__('pages.about.pillars') as $p)
                <div class="group flex flex-col justify-between rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm transition-shadow hover:shadow-md">
                    <div class="flex flex-col gap-space-sm">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-surface-container-high text-primary transition-colors group-hover:bg-primary-container group-hover:text-on-primary">
                            <span class="material-symbols-outlined text-[30px]">{{ $p['icon'] }}</span>
                        </div>
                        <span class="inline-block w-fit rounded-full bg-surface-container px-3 py-1 text-label-sm font-label-sm font-bold text-on-surface-variant">{{ $p['chip'] }}</span>
                        <h3 class="text-title-md font-title-md font-bold text-primary">{{ $p['title'] }}</h3>
                        <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ $p['desc'] }}</p>
                    </div>
                    <div class="mt-space-lg flex items-center gap-2 border-t border-surface-variant/40 pt-space-sm text-label-md font-label-md font-bold text-on-tertiary-container">
                        <span class="material-symbols-outlined text-[18px]">{{ $p['foot_icon'] }}</span>
                        <span>{{ $p['foot'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Principles / stats --}}
    <section class="rounded-3xl bg-primary-container p-space-lg text-on-primary md:p-space-xl">
        <div class="mx-auto mb-space-lg max-w-2xl text-center">
            <span class="mb-1 block text-label-md font-label-md font-bold tracking-wider text-primary-fixed-dim">{{ __('pages.about.stats_eyebrow') }}</span>
            <h2 class="text-headline-md font-headline-md font-bold text-on-primary">{{ __('pages.about.stats_title') }}</h2>
            <p class="mt-2 text-body-md font-body-md text-on-primary-container">{{ __('pages.about.stats_sub') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            @foreach (__('pages.about.stats') as $s)
                <div class="flex flex-col items-center rounded-2xl bg-on-primary/10 p-space-lg text-center">
                    <span class="material-symbols-outlined mb-2 text-[36px] text-primary-fixed">{{ $s['icon'] }}</span>
                    <span class="text-[36px] font-headline-lg font-bold tracking-tight text-on-primary">{{ $s['value'] }}</span>
                    <span class="mt-1 text-title-md font-title-md font-semibold text-primary-fixed-dim">{{ $s['label'] }}</span>
                    <span class="mt-2 text-label-sm font-label-sm text-on-primary-container">{{ $s['sub'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Guarantee charter + terms --}}
    <section class="flex flex-col gap-space-lg">
        <div class="rounded-3xl bg-surface-container-low p-space-lg shadow-sm md:p-space-xl">
            <div class="flex flex-col items-start justify-between gap-space-lg lg:flex-row lg:items-center">
                <div class="flex items-start gap-space-md">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-secondary-container text-on-primary shadow-sm">
                        <span class="material-symbols-outlined text-[36px]">shield</span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-secondary-fixed px-3 py-1 text-label-md font-label-md font-bold text-on-secondary-fixed">
                                <span class="material-symbols-outlined text-[16px]">stars</span>{{ __('pages.about.guarantee_pledge') }}
                            </span>
                            <x-guarantee-badge />
                        </div>
                        <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('pages.about.terms_title') }}</h2>
                        <p class="max-w-2xl text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __('pages.about.guarantee_desc') }}</p>
                    </div>
                </div>
                <div class="w-full shrink-0 rounded-2xl bg-surface-container-lowest p-space-md shadow-sm lg:w-auto">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[28px] text-tertiary-container">handshake</span>
                        <div>
                            <span class="block text-label-sm font-label-sm text-outline">{{ __('pages.about.guarantee_state_label') }}</span>
                            <span class="text-[16px] font-bold text-primary">{{ __('pages.about.guarantee_state_value') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-space-lg lg:grid-cols-3">
            {{-- Buyer rights --}}
            <div class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-container-high text-primary">
                        <span class="material-symbols-outlined text-[22px]">how_to_reg</span>
                    </div>
                    <h3 class="text-title-md font-title-md font-bold text-primary">{{ __('pages.about.buyer_title') }}</h3>
                </div>
                <ul class="flex flex-col gap-3">
                    @foreach (__('pages.about.buyer') as $line)
                        <li class="flex items-start gap-2 text-body-md font-body-md text-on-surface-variant">
                            <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-primary">check</span><span>{{ $line }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Seller rules --}}
            <div class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-error-container text-error">
                        <span class="material-symbols-outlined text-[22px]">policy</span>
                    </div>
                    <h3 class="text-title-md font-title-md font-bold text-primary">{{ __('pages.about.seller_title') }}</h3>
                </div>
                <div class="rounded-xl bg-error-container/40 p-space-sm text-on-surface">
                    <div class="mb-1 flex items-center gap-1.5 text-[14px] font-bold text-error">
                        <span class="material-symbols-outlined text-[16px]">warning</span><span>{{ __('pages.about.seller_warning_title') }}</span>
                    </div>
                    <p class="text-label-md font-label-md leading-relaxed text-on-surface-variant">{{ __('pages.about.seller_warning_desc') }}</p>
                </div>
                <ul class="flex flex-col gap-3">
                    @foreach (__('pages.about.seller') as $line)
                        <li class="flex items-start gap-2 text-body-md font-body-md text-on-surface-variant">
                            <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-error">close</span><span>{{ $line }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Refund policy --}}
            <div class="flex flex-col gap-space-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-container-high text-primary">
                        <span class="material-symbols-outlined text-[22px]">currency_exchange</span>
                    </div>
                    <h3 class="text-title-md font-title-md font-bold text-primary">{{ __('pages.about.refund_title') }}</h3>
                </div>
                <ul class="flex flex-col gap-3">
                    @foreach (__('pages.about.refund') as $line)
                        <li class="flex items-start gap-2 text-body-md font-body-md text-on-surface-variant">
                            <span class="material-symbols-outlined mt-0.5 shrink-0 text-[18px] text-tertiary-container">task_alt</span><span>{{ $line }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-primary to-primary-container p-space-lg text-on-primary shadow-lg md:p-space-xl">
        <div class="flex flex-col items-center justify-between gap-space-lg lg:flex-row">
            <div class="flex flex-col gap-2 text-center lg:text-start">
                <h2 class="text-headline-md font-headline-md font-bold text-on-primary">{{ __('pages.about.cta_title') }}</h2>
                <p class="max-w-xl text-body-lg font-body-lg text-on-primary-container">{{ __('pages.about.cta_desc') }}</p>
            </div>
            <div class="flex w-full shrink-0 flex-col items-center gap-space-md sm:w-auto sm:flex-row">
                <a href="{{ route('home') }}" wire:navigate class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-surface-container-lowest px-space-xl text-[15px] font-bold text-primary shadow-md transition-transform hover:bg-surface-container-high active:scale-95 sm:w-auto">
                    <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('pages.about.cta_explore') }}
                </a>
                <a href="{{ route('sell') }}" wire:navigate class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-secondary-container px-space-xl text-[15px] font-bold text-on-primary shadow-md transition-transform hover:bg-secondary active:scale-95 sm:w-auto">
                    <span class="material-symbols-outlined text-[20px]">sell</span>{{ __('pages.about.cta_sell') }}
                </a>
            </div>
        </div>
    </section>
</div>

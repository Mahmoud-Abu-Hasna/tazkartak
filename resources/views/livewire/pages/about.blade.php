@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-xl py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Hero + tabs --}}
    <section class="flex flex-col gap-space-md">
        <div class="flex flex-col gap-space-sm">
            <div class="inline-flex w-fit items-center gap-space-xs rounded-full bg-tertiary-fixed px-3 py-1 text-label-md font-label-md font-bold text-on-tertiary-fixed">
                <span class="material-symbols-outlined text-[16px]">verified_user</span><span>{{ __('pages.about.badge') }}</span>
            </div>
            <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('pages.about.title') }}</h1>
            <p class="max-w-3xl text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('pages.about.subtitle') }}</p>
        </div>
        <x-page-tabs current="about" />
    </section>

    {{-- Pillars --}}
    <section class="flex flex-col gap-space-md">
        <div class="flex flex-col">
            <span class="text-label-md font-label-md font-bold text-secondary">{{ __('pages.about.pillars_eyebrow') }}</span>
            <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('pages.about.pillars_title') }}</h2>
        </div>
        <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
            @foreach (__('pages.about.pillars') as $p)
                <div class="flex flex-col gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-surface-container-high text-primary-container">
                        <span class="material-symbols-outlined text-[28px]">{{ $p['icon'] }}</span>
                    </div>
                    <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ $p['title'] }}</h3>
                    <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ $p['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Stats --}}
    <section class="grid grid-cols-2 gap-space-md rounded-2xl bg-primary-container p-space-lg text-on-primary lg:grid-cols-4">
        @foreach (__('pages.about.stats') as $s)
            <div class="flex flex-col items-center gap-1 text-center">
                <span class="text-headline-lg font-headline-lg font-bold">{{ $s['value'] }}</span>
                <span class="text-label-md font-label-md text-primary-fixed-dim">{{ $s['label'] }}</span>
            </div>
        @endforeach
    </section>

    {{-- Guarantee + terms --}}
    <section class="flex flex-col gap-space-md">
        <div class="flex flex-col gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-low p-space-lg">
            <x-guarantee-badge size="lg" />
            <h2 class="text-headline-md font-headline-md font-bold text-primary">{{ __('pages.about.terms_title') }}</h2>
        </div>
        <div class="grid grid-cols-1 gap-space-md lg:grid-cols-3">
            @foreach ([['how_to_reg', 'buyer', 'text-primary'], ['policy', 'seller', 'text-error'], ['currency_exchange', 'refund', 'text-on-tertiary-container']] as [$icon, $key, $accent])
                <div class="flex flex-col gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-lg shadow-sm">
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-[22px] {{ $accent }}">{{ $icon }}</span>
                        <h3 class="text-title-md font-title-md font-bold text-primary">{{ __("pages.about.{$key}_title") }}</h3>
                    </div>
                    <ul class="flex flex-col gap-space-sm">
                        @foreach (__("pages.about.$key") as $line)
                            <li class="flex items-start gap-2 text-body-md font-body-md text-on-surface-variant">
                                <span class="material-symbols-outlined mt-0.5 text-[18px] {{ $accent }}">check</span><span>{{ $line }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
</div>

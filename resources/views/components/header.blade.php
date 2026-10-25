@php($locale = app()->getLocale())
{{-- Unified header — present on every screen (handoff-brief.md rule). --}}
<header class="sticky top-0 z-40 border-b border-indigo-brand-100 bg-indigo-brand text-white shadow-ambient">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3">

        {{-- Logo (leading side) --}}
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-element bg-orange-brand text-sm font-bold">ت</span>
            <span>{{ __('layout.brand') }}</span>
        </a>

        {{-- Centered search --}}
        <div class="order-last w-full flex-1 md:order-none md:w-auto">
            <label class="relative block">
                <span class="sr-only">{{ __('layout.header.search_placeholder') }}</span>
                <input
                    type="search"
                    placeholder="{{ __('layout.header.search_placeholder') }}"
                    class="w-full rounded-element border-0 bg-white/95 px-4 py-2.5 text-sm text-indigo-brand-900 placeholder:text-indigo-brand-700/60 focus:ring-2 focus:ring-orange-brand focus:outline-none"
                >
            </label>
        </div>

        {{-- Trailing controls --}}
        <div class="flex items-center gap-3 text-sm">
            <a href="#"
               class="hidden rounded-element bg-orange-brand px-4 py-2 font-semibold text-white transition hover:brightness-110 sm:inline-block">
                {{ __('layout.header.sell_ticket') }}
            </a>

            {{-- Country / city selector --}}
            <button type="button"
                    class="hidden items-center gap-1 rounded-element bg-white/10 px-3 py-2 lg:inline-flex">
                🇸🇦 <span>{{ __('layout.header.country_city') }}</span> <span aria-hidden="true">⌄</span>
            </button>

            {{-- Trust badge --}}
            <span class="hidden items-center gap-1 rounded-element bg-emerald-brand px-3 py-2 font-semibold lg:inline-flex">
                ✓ {{ __('layout.header.verified') }}
            </span>

            {{-- Currency switcher (placeholder — wired in Phase 3 via CountryContext) --}}
            <button type="button" class="hidden rounded-element bg-white/10 px-3 py-2 md:inline-block">
                SAR
            </button>

            {{-- Language switcher (AR/EN) --}}
            <a href="{{ route('locale.switch', $locale === 'ar' ? 'en' : 'ar') }}"
               class="rounded-element bg-white/10 px-3 py-2 font-semibold">
                {{ $locale === 'ar' ? __('layout.lang_en') : __('layout.lang_ar') }}
            </a>

            {{-- Account --}}
            <a href="#" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/10"
               aria-label="{{ __('layout.header.account') }}">
                <span aria-hidden="true">👤</span>
            </a>
        </div>
    </div>
</header>

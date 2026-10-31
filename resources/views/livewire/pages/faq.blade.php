@php($locale = app()->getLocale())
<div dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="flex w-full flex-col gap-space-lg"
     x-data="{
        q: '', cat: 'all', open: null,
        items: @js(array_values($items)),
        get filtered() {
            return this.items.filter(i =>
                (this.cat === 'all' || i.cat === this.cat) &&
                (this.q === '' || (i.q + ' ' + i.a).toLowerCase().includes(this.q.toLowerCase()))
            );
        }
     }">
    {{-- Header band + tabs --}}
    <section class="rounded-3xl bg-surface-container-low p-space-lg md:p-space-xl">
        <nav aria-label="{{ __('pages.faq.title') }}" class="mb-space-md flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
                <span class="material-symbols-outlined text-[16px]">home</span>
                <span>{{ __('pages.contact.breadcrumb_home') }}</span>
            </a>
            <span class="material-symbols-outlined text-[14px] text-outline rtl:rotate-180">chevron_right</span>
            <span class="font-bold text-primary">{{ __('pages.faq.title') }}</span>
        </nav>

        <div class="flex max-w-3xl flex-col gap-space-sm">
            <span class="inline-flex w-fit items-center gap-space-xs rounded-full bg-surface-container-high px-3 py-1.5 text-label-md font-label-md font-bold text-on-primary-fixed-variant">
                <span class="material-symbols-outlined text-[16px] text-secondary">help</span><span>{{ __('pages.faq.eyebrow') }}</span>
            </span>
            <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ __('pages.faq.title') }}</h1>
            <p class="text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('pages.faq.subtitle') }}</p>
        </div>

        <div class="mt-space-lg">
            <x-page-tabs current="faq" />
        </div>
    </section>

    {{-- Reliability highlights --}}
    <div class="grid grid-cols-1 gap-space-md md:grid-cols-3">
        @foreach (__('pages.faq.highlights') as $h)
            <div class="flex items-center gap-space-md rounded-2xl bg-surface-container-lowest p-space-md shadow-sm">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-tertiary-fixed/40 text-on-tertiary-container">
                    <span class="material-symbols-outlined text-[24px]">{{ $h['icon'] }}</span>
                </div>
                <div>
                    <span class="block text-title-md font-title-md font-bold text-primary">{{ $h['title'] }}</span>
                    <span class="text-label-md font-label-md text-on-surface-variant">{{ $h['desc'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Search + filters --}}
    <div class="rounded-2xl bg-surface-container-lowest p-space-lg shadow-sm">
        <div class="relative flex items-center">
            <span class="material-symbols-outlined pointer-events-none absolute start-4 text-[22px] text-on-surface-variant">search</span>
            <input x-model="q" type="search" placeholder="{{ __('pages.faq.search_ph') }}"
                   class="h-14 w-full rounded-xl bg-surface-container-low px-4 ps-12 text-body-lg font-body-lg text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container/20 focus:outline-none">
        </div>
        <div class="mt-space-md flex flex-wrap items-center gap-space-xs">
            <span class="text-label-md font-label-md text-outline">{{ __('pages.faq.filter_label') }}:</span>
            @foreach ($cats as $key => $label)
                <button type="button" @click="cat = '{{ $key }}'"
                        :class="cat === '{{ $key }}' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface'"
                        class="rounded-xl px-4 py-2 text-label-md font-label-md font-semibold transition-all">{{ $label }}@if ($key === 'all')<span x-text="' ('+items.length+')'"></span>@endif</button>
            @endforeach
        </div>
    </div>

    {{-- Accordion --}}
    <div class="flex flex-col gap-space-sm">
        <template x-for="(item, idx) in filtered" :key="idx">
            <div class="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
                <button type="button" @click="open === idx ? open = null : open = idx"
                        class="flex w-full items-center justify-between gap-space-md p-space-lg text-start transition-colors hover:bg-surface-container-low/40">
                    <div class="flex min-w-0 items-center gap-space-md">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container text-[16px] font-bold text-primary-container" x-text="String(idx + 1).padStart(2, '0')"></span>
                        <span class="text-title-md font-title-md font-bold leading-snug text-on-surface" x-text="item.q"></span>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-surface-container-low text-on-surface-variant transition-transform" :class="open === idx && 'rotate-180'">
                        <span class="material-symbols-outlined text-[20px]">keyboard_arrow_down</span>
                    </span>
                </button>
                <div x-show="open === idx" x-transition.opacity x-cloak>
                    <p class="px-space-lg pb-space-lg text-body-lg font-body-lg leading-relaxed text-on-surface-variant" x-text="item.a"></p>
                </div>
            </div>
        </template>

        <div x-show="filtered.length === 0" x-cloak class="flex flex-col items-center gap-space-sm rounded-2xl bg-surface-container-lowest p-space-xl text-center shadow-sm">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-container-high text-on-surface-variant">
                <span class="material-symbols-outlined text-[32px]">manage_search</span>
            </div>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('pages.faq.no_results') }}</p>
        </div>
    </div>

    {{-- Help CTA --}}
    <div class="relative overflow-hidden rounded-2xl bg-primary p-space-lg text-on-primary shadow-lg md:p-space-xl">
        <div class="pointer-events-none absolute -bottom-12 -end-12 h-64 w-64 rounded-full bg-secondary-container/20 blur-2xl"></div>
        <div class="relative z-10 flex flex-col items-center justify-between gap-space-lg md:flex-row">
            <div class="flex items-center gap-space-md">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-on-primary/10">
                    <span class="material-symbols-outlined text-[36px] text-secondary-fixed">headset_mic</span>
                </div>
                <div>
                    <h3 class="text-headline-sm font-headline-sm font-bold">{{ __('pages.faq.help_title') }}</h3>
                    <p class="text-body-md font-body-md text-primary-fixed">{{ __('pages.faq.help_desc') }}</p>
                </div>
            </div>
            <div class="flex w-full shrink-0 flex-col gap-space-sm sm:flex-row md:w-auto">
                <a href="{{ route('contact') }}" wire:navigate class="flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-secondary-container px-6 text-[15px] font-bold text-on-primary transition-all hover:bg-secondary active:scale-95 md:flex-initial">
                    <span class="material-symbols-outlined text-[20px]">contact_support</span>{{ __('pages.faq.help_cta') }}
                </a>
                <a href="{{ route('contact') }}" wire:navigate class="flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-on-primary/15 px-6 text-[15px] font-bold text-on-primary transition-all hover:bg-on-primary/25 active:scale-95 md:flex-initial">
                    <span class="material-symbols-outlined text-[20px] text-tertiary-fixed">chat</span>{{ __('pages.faq.help_whatsapp') }}
                </a>
            </div>
        </div>
    </div>
</div>

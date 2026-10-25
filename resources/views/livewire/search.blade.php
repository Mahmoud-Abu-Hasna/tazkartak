@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Search panel --}}
    <div class="rounded-xl border border-surface-variant/40 bg-surface-container-lowest p-space-md shadow-sm">
        <div class="relative flex items-center">
            <span class="material-symbols-outlined pointer-events-none absolute {{ $locale === 'ar' ? 'right-4' : 'left-4' }} text-[22px] text-on-surface-variant">search</span>
            <input wire:model.live.debounce.400ms="q" type="search" autofocus placeholder="{{ __('layout.header.search_placeholder') }}"
                   class="h-12 w-full rounded-xl bg-surface-container-low {{ $locale === 'ar' ? 'pr-12 pl-4' : 'pl-12 pr-4' }} text-body-md font-body-md text-on-surface shadow-inner transition-all placeholder:text-on-surface-variant focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
            <span wire:loading wire:target="q" class="absolute {{ $locale === 'ar' ? 'left-4' : 'right-4' }} text-label-sm text-on-surface-variant">…</span>
        </div>
        @if ($popular->isNotEmpty())
            <div class="mt-space-md flex flex-wrap items-center gap-2 border-t border-surface-variant/30 pt-space-sm">
                <span class="flex items-center gap-1.5 text-label-md font-label-md font-bold text-on-surface-variant">
                    <span class="material-symbols-outlined text-[18px] text-secondary-container">trending_up</span>{{ __('browse.search.popular') }}:
                </span>
                @foreach ($popular as $p)
                    <button type="button" wire:click="$set('q', @js($p))" class="rounded-full bg-surface-container px-3 py-1.5 text-label-md font-label-md text-on-surface transition-all hover:bg-primary-container hover:text-on-primary">{{ $p }}</button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($term === '')
        {{-- Prompt --}}
        <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                <span class="material-symbols-outlined text-[44px]">search</span>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.prompt_title') }}</h1>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('browse.search.prompt_desc') }}</p>
        </div>
    @elseif ($results->isNotEmpty())
        <div class="flex items-center justify-between">
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.results_for', ['q' => $term]) }}</h1>
            <span class="text-label-md font-label-md text-on-surface-variant">{{ __('browse.search.count', ['count' => $results->count()]) }}</span>
        </div>
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($results as $event)
                <x-event-card :event="$event" />
            @endforeach
        </div>
    @else
        {{-- Empty with suggestions --}}
        <div class="flex flex-col items-center gap-space-md rounded-2xl border border-surface-variant/50 bg-surface-container-lowest p-space-lg text-center shadow-sm sm:p-space-xl">
            <div class="relative flex h-24 w-24 items-center justify-center">
                <div class="flex h-20 w-20 items-center justify-center rounded-full bg-primary-container/10 text-primary-container">
                    <span class="material-symbols-outlined text-[44px]">search_off</span>
                </div>
                <div class="absolute -bottom-1 {{ $locale === 'ar' ? '-left-1' : '-right-1' }} flex h-8 w-8 items-center justify-center rounded-full bg-secondary-container text-on-secondary shadow-md">
                    <span class="material-symbols-outlined text-[18px]">priority_high</span>
                </div>
            </div>
            <h1 class="text-headline-md font-headline-md font-bold text-primary">{{ __('browse.search.empty_title', ['q' => $term]) }}</h1>
            <p class="max-w-2xl text-body-lg font-body-lg leading-relaxed text-on-surface-variant">{{ __('browse.search.empty_desc') }}</p>

            <div class="grid w-full max-w-4xl grid-cols-1 gap-space-md text-start md:grid-cols-3">
                @php($sugg = [['spellcheck', 's1'], ['location_city', 's2'], ['public', 's3']])
                @foreach ($sugg as [$icon, $k])
                    <div class="flex items-start gap-space-sm rounded-xl border border-surface-variant/40 bg-surface-container-low p-space-md">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container text-primary">
                            <span class="material-symbols-outlined text-[22px]">{{ $icon }}</span>
                        </div>
                        <div>
                            <h4 class="mb-1 text-body-lg font-body-lg font-bold text-on-surface">{{ __("browse.search.{$k}_t") }}</h4>
                            <p class="text-body-md font-body-md leading-relaxed text-on-surface-variant">{{ __("browse.search.{$k}_d") }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <a href="{{ route('home') }}" wire:navigate class="flex h-12 items-center gap-2 rounded-xl bg-primary-container px-space-lg text-title-md font-title-md text-on-primary transition-all hover:bg-primary">
                <span class="material-symbols-outlined text-[20px]">explore</span>{{ __('browse.search.browse_all') }}
            </a>
        </div>
    @endif
</div>

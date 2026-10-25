@php($locale = app()->getLocale())
<div class="flex w-full flex-col gap-space-lg py-space-md" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    {{-- Header --}}
    <div class="flex flex-col gap-space-xs">
        <nav class="flex items-center gap-space-xs text-label-md font-label-md text-on-surface-variant">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-1 transition-colors hover:text-primary">
                <span class="material-symbols-outlined text-[16px]">home</span>{{ __('layout.header.all_events') }}
            </a>
            <span class="material-symbols-outlined text-[14px] text-outline">{{ $locale === 'ar' ? 'chevron_left' : 'chevron_right' }}</span>
            <span class="font-bold text-primary">{{ $category->name }}</span>
        </nav>
        <h1 class="text-headline-lg font-headline-lg font-bold tracking-tight text-primary">{{ $category->name }}</h1>
    </div>

    {{-- Filters --}}
    <div class="flex items-center gap-space-xs overflow-x-auto pb-1">
        @foreach (['all', 'upcoming', 'past'] as $f)
            <button type="button" wire:click="setFilter('{{ $f }}')"
                    class="rounded-full px-space-md py-1.5 text-label-md font-label-md transition-colors {{ $filter === $f ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container-lowest text-on-surface-variant hover:text-on-surface' }}">
                {{ __("browse.category.$f") }}
            </button>
        @endforeach
        <span class="ms-auto text-label-md font-label-md text-on-surface-variant">{{ __('browse.category.count', ['count' => $events->count()]) }}</span>
    </div>

    {{-- Grid --}}
    @if ($events->isNotEmpty())
        <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($events as $event)
                <x-event-card :event="$event" />
            @endforeach
        </div>
    @else
        <div class="flex flex-col items-center gap-space-sm rounded-2xl border border-surface-variant/40 bg-surface-container-lowest p-space-xl text-center">
            <span class="material-symbols-outlined text-[40px] text-outline">event_busy</span>
            <p class="max-w-md text-body-md font-body-md text-on-surface-variant">{{ __('browse.category.empty', ['country' => $country?->name ?? '—']) }}</p>
        </div>
    @endif
</div>

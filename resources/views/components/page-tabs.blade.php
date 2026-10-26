@props(['current'])

@php
    $tabs = [
        'about' => ['route' => 'about', 'icon' => 'info'],
        'faq' => ['route' => 'faq', 'icon' => 'quiz'],
        'contact' => ['route' => 'contact', 'icon' => 'support_agent'],
    ];
@endphp

<div class="flex items-center gap-space-xs overflow-x-auto">
    @foreach ($tabs as $key => $t)
        <a href="{{ route($t['route']) }}" wire:navigate
           class="flex items-center gap-2 whitespace-nowrap rounded-xl px-space-md py-2.5 text-[15px] font-semibold transition-all {{ $current === $key ? 'bg-primary-container text-on-primary shadow-sm' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}">
            <span class="material-symbols-outlined text-[18px]">{{ $t['icon'] }}</span>
            <span>{{ __("pages.tabs.$key") }}</span>
        </a>
    @endforeach
</div>

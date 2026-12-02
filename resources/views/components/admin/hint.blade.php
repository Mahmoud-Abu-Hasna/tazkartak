@props([
    'icon' => 'info',
])

<div role="note" {{ $attributes->merge(['class' => 'flex items-start gap-space-sm rounded-xl border border-primary-container/20 bg-primary-container/10 px-space-md py-space-sm text-label-md font-label-md text-on-surface-variant']) }}>
    <span class="material-symbols-outlined mt-px shrink-0 text-[18px] text-primary-container" aria-hidden="true">{{ $icon }}</span>
    <p class="min-w-0 flex-1 leading-relaxed">{{ $slot }}</p>
</div>

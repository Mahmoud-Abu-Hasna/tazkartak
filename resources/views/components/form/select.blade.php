@props([
    'icon' => null,
    'height' => 'h-12',
    'wrapperClass' => '',
    'error' => false,
])

<div class="relative {{ $wrapperClass }}">
    @if ($icon)
        <span class="material-symbols-outlined pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-[20px] text-outline" style="direction:inherit" aria-hidden="true">{{ $icon }}</span>
    @endif
    <select {{ $attributes->merge([
        'class' => "$height block w-full cursor-pointer appearance-none truncate rounded-xl border-0 bg-surface-container-low pe-10 text-start text-body-md font-body-md text-on-surface transition-all focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 " . ($icon ? 'ps-11' : 'ps-4') . ($error ? ' ring-2 ring-error' : ''),
    ]) }}>
        {{ $slot }}
    </select>
    <span class="material-symbols-outlined pointer-events-none absolute inset-y-0 end-3.5 flex items-center text-[20px] text-outline" style="direction:inherit" aria-hidden="true">expand_more</span>
</div>

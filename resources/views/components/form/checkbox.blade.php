@props([
    'size' => 'h-5 w-5',
    'wrapperClass' => '',
])

<span class="relative inline-flex {{ $wrapperClass }}">
    <input {{ $attributes->merge([
        'type' => 'checkbox',
        'class' => "peer $size shrink-0 cursor-pointer appearance-none rounded-md border-2 border-outline-variant bg-surface-container-lowest transition-colors checked:border-secondary-container checked:bg-secondary-container focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60",
    ]) }}>
    <svg class="pointer-events-none absolute inset-0 h-full w-full p-[3px] text-on-secondary opacity-0 transition-opacity peer-checked:opacity-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7" /></svg>
</span>

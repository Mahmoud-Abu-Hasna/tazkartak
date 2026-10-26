@php
    $sizes = [
        'sm' => 'gap-1.5 px-2.5 py-1 text-label-sm font-label-sm',
        'md' => 'gap-space-xs px-space-md py-1.5 text-label-md font-label-md',
        'lg' => 'gap-space-sm px-space-md py-2 text-title-md font-title-md',
    ];
    $style = $sizes[$size] ?? $sizes['md'];
    $icon = $size === 'lg' ? 'text-[22px]' : ($size === 'sm' ? 'text-[14px]' : 'text-[18px]');
@endphp

<span {{ $attributes->merge(['class' => "inline-flex w-fit items-center rounded-full bg-tertiary-container font-bold text-tertiary-fixed $style"]) }}>
    <span class="material-symbols-outlined {{ $icon }} text-tertiary-fixed-dim" style="font-variation-settings:'FILL' 1;">verified_user</span>
    <span>{{ __('layout.guarantee_badge') }}</span>
</span>

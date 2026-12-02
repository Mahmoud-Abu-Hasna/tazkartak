@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm']) }}>
    @if ($title || $subtitle || $icon || isset($actions))
        <header class="mb-space-md flex flex-wrap items-center justify-between gap-space-sm">
            <div class="flex min-w-0 items-center gap-space-sm">
                @if ($icon)
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-container/10 text-primary-container">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $icon }}</span>
                    </span>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="text-body-md text-on-surface-variant">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-space-sm">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>

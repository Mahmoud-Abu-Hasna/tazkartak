@php($locale = app()->getLocale())
{{-- Mobile/tablet bottom navigation (< lg). Primary destinations live here so the top
     bar can stay minimal (logo + language + region). Hidden on desktop, which keeps the
     full top bar + category sub-nav. Depends on ctx* data from the header View composer. --}}
<div x-data="{ cats: false }" class="lg:hidden">
    {{-- Categories bottom sheet --}}
    <div x-show="cats" x-cloak>
        <div x-show="cats" x-transition.opacity @click="cats = false"
             class="fixed inset-0 z-[60] bg-black/40"></div>
        <div x-show="cats" x-cloak
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             class="fixed inset-x-0 bottom-0 z-[60] max-h-[70vh] overflow-y-auto rounded-t-3xl bg-surface-container-lowest p-space-md pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-ambient-lg"
             role="dialog" aria-modal="true" aria-label="{{ __('layout.bottom_nav.categories_title') }}">
            <div class="mx-auto mb-space-sm h-1.5 w-10 rounded-full bg-surface-variant"></div>
            <div class="mb-space-sm flex items-center justify-between">
                <h2 class="text-title-md font-title-md font-bold text-on-surface">{{ __('layout.bottom_nav.categories_title') }}</h2>
                <button type="button" @click="cats = false" class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low" aria-label="{{ __('layout.bottom_nav.close') }}">
                    <span class="material-symbols-outlined text-[22px]">close</span>
                </button>
            </div>
            {{-- Deferred until the sheet opens (x-if) so the category grid is not in the
                 initial HTML of every page (the desktop sub-nav already carries these links). --}}
            <template x-if="cats">
                <div class="grid grid-cols-2 gap-space-sm">
                    <a href="{{ route('home') }}" wire:navigate @click="cats = false"
                       class="flex items-center gap-space-sm rounded-xl bg-surface-container-low px-space-md py-3 text-body-md font-body-md font-medium text-on-surface transition-colors hover:bg-surface-container">
                        <span class="material-symbols-outlined text-[22px] text-primary-container">confirmation_number</span>
                        <span>{{ __('layout.header.all_events') }}</span>
                    </a>
                    @foreach ($ctxCategories as $category)
                        <a href="{{ route('category', $category->slug) }}" wire:navigate @click="cats = false"
                           class="flex items-center gap-space-sm rounded-xl bg-surface-container-low px-space-md py-3 text-body-md font-body-md font-medium text-on-surface transition-colors hover:bg-surface-container">
                            <span class="material-symbols-outlined text-[22px] text-primary-container">{{ $category->display_icon }}</span>
                            <span class="truncate">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </template>
        </div>
    </div>

    {{-- Fixed bottom bar --}}
    <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-surface-variant/50 bg-surface-container-lowest pb-[env(safe-area-inset-bottom)] shadow-[0_-1px_12px_rgba(36,20,66,0.08)]"
         aria-label="{{ __('layout.header.menu') }}">
        <div class="mx-auto flex h-16 max-w-md items-stretch justify-around px-space-xs">
            {{-- Home --}}
            <a href="{{ route('home') }}" wire:navigate @class([
                'flex flex-1 flex-col items-center justify-center gap-0.5 text-label-sm font-label-sm transition-colors',
                'text-primary-container' => request()->routeIs('home'),
                'text-on-surface-variant hover:text-on-surface' => ! request()->routeIs('home'),
            ])>
                <span class="material-symbols-outlined text-[24px]" @style(['font-variation-settings: \'FILL\' 1' => request()->routeIs('home')])>home</span>
                <span>{{ __('layout.bottom_nav.home') }}</span>
            </a>

            {{-- Search --}}
            <a href="{{ route('search') }}" wire:navigate @class([
                'flex flex-1 flex-col items-center justify-center gap-0.5 text-label-sm font-label-sm transition-colors',
                'text-primary-container' => request()->routeIs('search'),
                'text-on-surface-variant hover:text-on-surface' => ! request()->routeIs('search'),
            ])>
                <span class="material-symbols-outlined text-[24px]" @style(['font-variation-settings: \'FILL\' 1' => request()->routeIs('search')])>search</span>
                <span>{{ __('layout.bottom_nav.search') }}</span>
            </a>

            {{-- Sell — elevated center action --}}
            <a href="{{ route('sell') }}" wire:navigate class="flex flex-1 flex-col items-center justify-end gap-0.5 pb-1.5 text-label-sm font-label-sm text-on-surface-variant">
                <span class="-mt-6 flex h-14 w-14 items-center justify-center rounded-full bg-orange-brand-cta text-on-secondary shadow-ambient-lg ring-4 ring-surface-container-lowest transition-transform active:scale-95">
                    <span class="material-symbols-outlined text-[28px]">add</span>
                </span>
                <span class="font-bold text-on-surface">{{ __('layout.bottom_nav.sell') }}</span>
            </a>

            {{-- Categories — opens the sheet --}}
            <button type="button" @click="cats = ! cats" :class="cats && 'text-primary-container'" @class([
                'flex flex-1 flex-col items-center justify-center gap-0.5 text-label-sm font-label-sm transition-colors text-on-surface-variant hover:text-on-surface',
            ]) :aria-expanded="cats">
                <span class="material-symbols-outlined text-[24px]">category</span>
                <span>{{ __('layout.bottom_nav.categories') }}</span>
            </button>

            {{-- Account --}}
            @auth
                <a href="{{ route('dashboard') }}" wire:navigate @class([
                    'flex flex-1 flex-col items-center justify-center gap-0.5 text-label-sm font-label-sm transition-colors',
                    'text-primary-container' => request()->routeIs('dashboard'),
                    'text-on-surface-variant hover:text-on-surface' => ! request()->routeIs('dashboard'),
                ])>
                    <span class="material-symbols-outlined text-[24px]" @style(['font-variation-settings: \'FILL\' 1' => request()->routeIs('dashboard')])>person</span>
                    <span>{{ __('layout.bottom_nav.account') }}</span>
                </a>
            @else
                <a href="{{ route('login') }}" wire:navigate @class([
                    'flex flex-1 flex-col items-center justify-center gap-0.5 text-label-sm font-label-sm transition-colors',
                    'text-primary-container' => request()->routeIs('login'),
                    'text-on-surface-variant hover:text-on-surface' => ! request()->routeIs('login'),
                ])>
                    <span class="material-symbols-outlined text-[24px]">person</span>
                    <span>{{ __('layout.bottom_nav.account') }}</span>
                </a>
            @endauth
        </div>
    </nav>
</div>

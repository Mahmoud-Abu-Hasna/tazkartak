{{-- One category row (top-level or nested subcategory). Vars: $cat, $nested. Actions live on the Categories component. --}}
@php
    $btnCls = 'inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container';
@endphp
<div class="flex flex-wrap items-center justify-between gap-space-sm px-space-md py-3 {{ $cat->is_active ? '' : 'text-on-surface-variant' }}">
    <div class="flex min-w-0 items-center gap-space-sm">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-container/10 text-primary-container">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $cat->icon ?: 'label' }}</span>
        </span>
        <div class="min-w-0">
            <p class="truncate text-body-md font-body-md font-bold text-on-surface">{{ $cat->name }}</p>
            <p class="text-label-sm text-on-surface-variant" dir="ltr">{{ $cat->slug }}</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-1">
        @can('manage-categories')
            <button type="button" wire:click="toggleActive({{ $cat->id }})" wire:loading.attr="disabled" wire:target="toggleActive({{ $cat->id }})" aria-pressed="{{ $cat->is_active ? 'true' : 'false' }}"
                    class="rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container disabled:opacity-60">
                <x-admin.pill :tone="$cat->is_active ? 'success' : 'neutral'" :icon="$cat->is_active ? 'toggle_on' : 'toggle_off'">{{ $cat->is_active ? __('admin.categories.active') : __('admin.categories.inactive') }}</x-admin.pill>
            </button>
            <button type="button" wire:click="edit({{ $cat->id }})" class="{{ $btnCls }} text-secondary-container hover:bg-secondary-fixed/40">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>{{ __('admin.categories.edit') }}
            </button>
            <button type="button" wire:click="delete({{ $cat->id }})" wire:confirm="{{ __('admin.categories.delete_confirm') }}" class="{{ $btnCls }} text-error hover:bg-error-container/40">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>{{ __('admin.categories.delete') }}
            </button>
        @else
            <x-admin.pill :tone="$cat->is_active ? 'success' : 'neutral'" :icon="$cat->is_active ? 'toggle_on' : 'toggle_off'">{{ $cat->is_active ? __('admin.categories.active') : __('admin.categories.inactive') }}</x-admin.pill>
        @endcan
    </div>
</div>

@php
    $inputCls = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $labelCls = 'mb-1 block text-label-md font-label-md font-semibold text-on-surface-variant';
    $errCls = 'ring-2 ring-error';
    $btnCls = 'inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container';
@endphp
{{--
    Admin Categories. Component: App\Livewire\Admin\Categories  (FUNCTIONAL scaffold; frontend-developer to polish)
    View vars : $tree (top-level EventCategory with children + events_count), $parentOptions (top-level, excl. edited)
    Props     : $showForm, $editingId, $form_slug, $form_name_ar, $form_name_en, $form_icon, $form_parent_id,
                $form_is_active, $form_sort_order
    Actions   : create, edit(id), store, cancelForm, delete(id), toggleActive(id)
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.categories.title')" :subtitle="__('admin.categories.subtitle')" icon="category">
        @foreach (['created_msg', 'updated_msg', 'deleted_msg'] as $flashKey)
            @if (session($flashKey))
                <div class="mb-space-md flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ session($flashKey) }}
                </div>
            @endif
        @endforeach
        @if (session('error_msg'))
            <div class="mb-space-md flex items-center gap-2 rounded-xl border border-error/30 bg-error-container px-space-md py-space-sm text-label-md font-label-md text-on-error-container" role="alert">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">error</span>{{ session('error_msg') }}
            </div>
        @endif

        @unless ($showForm)
            @can('manage-categories')
                <div class="mb-space-md flex justify-end">
                    <button type="button" wire:click="create"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.categories.new_category') }}
                    </button>
                </div>
            @endcan
        @endunless

        @can('manage-categories')
        @if ($showForm)
            <form wire:submit="store" aria-labelledby="category-form-title"
                  class="mb-space-md flex flex-col gap-space-md rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md">
                <div class="flex items-center justify-between gap-space-sm">
                    <h3 id="category-form-title" class="flex items-center gap-2 text-title-md font-title-md font-bold text-on-surface">
                        <span class="material-symbols-outlined text-[18px] text-primary-container" aria-hidden="true">{{ $editingId ? 'edit' : 'add' }}</span>
                        {{ $editingId ? __('admin.categories.edit_category') : __('admin.categories.create_category') }}
                    </h3>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-body-md font-body-md font-semibold text-on-surface">
                        <input type="checkbox" wire:model="form_is_active" class="h-5 w-5 rounded accent-[#00875A] focus:ring-2 focus:ring-primary-container">
                        {{ __('admin.categories.form_active') }}
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="{{ $labelCls }}" for="cat-slug">{{ __('admin.categories.form_slug') }}</label>
                        <input id="cat-slug" type="text" dir="ltr" autocomplete="off" wire:model="form_slug" class="{{ $inputCls }} @error('form_slug') {{ $errCls }} @enderror" @error('form_slug') aria-invalid="true" @enderror>
                        @error('form_slug') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="cat-name-ar">{{ __('admin.categories.form_name_ar') }}</label>
                        <input id="cat-name-ar" type="text" dir="rtl" wire:model="form_name_ar" class="{{ $inputCls }} @error('form_name_ar') {{ $errCls }} @enderror" @error('form_name_ar') aria-invalid="true" @enderror>
                        @error('form_name_ar') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="cat-name-en">{{ __('admin.categories.form_name_en') }}</label>
                        <input id="cat-name-en" type="text" dir="ltr" wire:model="form_name_en" class="{{ $inputCls }} @error('form_name_en') {{ $errCls }} @enderror" @error('form_name_en') aria-invalid="true" @enderror>
                        @error('form_name_en') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="cat-icon">{{ __('admin.categories.form_icon') }}</label>
                        <input id="cat-icon" type="text" dir="ltr" autocomplete="off" wire:model="form_icon" class="{{ $inputCls }} @error('form_icon') {{ $errCls }} @enderror">
                        @error('form_icon') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="cat-parent">{{ __('admin.categories.form_parent') }}</label>
                        <select id="cat-parent" wire:model="form_parent_id" class="{{ $inputCls }} @error('form_parent_id') {{ $errCls }} @enderror" @error('form_parent_id') aria-invalid="true" @enderror>
                            <option value="">{{ __('admin.categories.form_none_parent') }}</option>
                            @foreach ($parentOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->name }}</option>
                            @endforeach
                        </select>
                        @error('form_parent_id') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="cat-sort">{{ __('admin.categories.form_sort_order') }}</label>
                        <input id="cat-sort" type="number" min="0" dir="ltr" wire:model="form_sort_order" class="{{ $inputCls }} text-start @error('form_sort_order') {{ $errCls }} @enderror">
                        @error('form_sort_order') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/60 pt-space-md">
                    <button type="submit" wire:loading.attr="disabled" wire:target="store"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.categories.save') }}
                    </button>
                    <button type="button" wire:click="cancelForm"
                            class="inline-flex h-11 items-center rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('admin.categories.cancel') }}</button>
                </div>
            </form>
        @endif
        @endcan

        @if ($tree->isEmpty())
            <div class="flex flex-col items-center gap-space-xs rounded-xl border border-dashed border-outline-variant bg-surface-container-low px-space-md py-space-xl text-center">
                <span class="material-symbols-outlined text-[30px] text-primary-container" aria-hidden="true">category</span>
                <p class="text-title-md font-title-md text-on-surface">{{ __('admin.categories.empty') }}</p>
            </div>
        @else
            <ul class="flex flex-col gap-space-sm">
                @foreach ($tree as $parent)
                    <li wire:key="cat-{{ $parent->id }}" class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest">
                        @include('livewire.admin.partials.category-row', ['cat' => $parent, 'nested' => false])
                        @if ($parent->children->isNotEmpty())
                            <ul class="ms-space-lg flex flex-col divide-y divide-surface-variant/50 border-s border-surface-variant/60 ps-space-sm" aria-label="{{ __('admin.categories.subcategories') }}">
                                @foreach ($parent->children as $child)
                                    <li wire:key="cat-{{ $child->id }}">
                                        @include('livewire.admin.partials.category-row', ['cat' => $child, 'nested' => true])
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.panel>
</div>

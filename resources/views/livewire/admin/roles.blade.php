@php
    $inputCls = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $labelCls = 'mb-1 block text-label-md font-label-md font-semibold text-on-surface-variant';
    $roleLabel = fn (string $n) => \Illuminate\Support\Facades\Lang::has('admin.roles.names.'.$n)
        ? __('admin.roles.names.'.$n)
        : \Illuminate\Support\Str::headline($n);
@endphp
{{--
    Admin Roles. Component: App\Livewire\Admin\Roles  (FUNCTIONAL scaffold; frontend-developer to polish)
    View vars : $roles (Collection of Role with permissions_count + users_count),
                $permissionGroups (area => permission names, only assignable), $isSuper, $undeletable (string[])
    Props     : $showForm, $editingId, $readOnly, $form_name, $selectedPermissions (string[])
    Actions   : create, edit(id), store, cancelForm, delete(id)
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.roles.title')" :subtitle="__('admin.roles.subtitle')" icon="admin_panel_settings">
        @can('manage-roles')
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
                <div class="mb-space-md flex justify-end">
                    <button type="button" wire:click="create"
                            class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>{{ __('admin.roles.new_role') }}
                    </button>
                </div>
            @endunless

            @if ($showForm)
                <form wire:submit="store" aria-labelledby="role-form-title"
                      class="mb-space-md flex flex-col gap-space-md rounded-card border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-ambient">
                    <h3 id="role-form-title" class="text-title-md font-title-md font-bold text-on-surface">
                        {{ $editingId ? __('admin.roles.edit_role') : __('admin.roles.create_role') }}
                    </h3>

                    @if ($readOnly)
                        <p class="flex items-center gap-2 rounded-xl bg-secondary-fixed/40 px-space-md py-space-sm text-label-md font-label-md text-on-secondary-fixed" role="note">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>{{ __('admin.roles.cannot_edit_super_admin') }}
                        </p>
                    @endif

                    <div class="max-w-md">
                        <label class="{{ $labelCls }}" for="r-name">{{ __('admin.roles.form_name') }}</label>
                        <input id="r-name" type="text" dir="ltr" autocomplete="off" wire:model="form_name" @disabled($readOnly || $nameLocked)
                               class="{{ $inputCls }} @error('form_name') ring-2 ring-error @enderror">
                        @error('form_name') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <fieldset @class(['select-none' => $readOnly])>
                        <legend class="{{ $labelCls }}">{{ __('admin.roles.form_permissions') }}</legend>
                        <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 xl:grid-cols-3 {{ $readOnly ? 'opacity-60' : '' }}">
                            @foreach ($permissionGroups as $area => $perms)
                                <div class="flex flex-col gap-space-sm rounded-xl border border-surface-variant/60 p-space-sm {{ $readOnly ? 'bg-surface-container-low' : 'bg-surface-container-lowest' }}" wire:key="area-{{ $area }}">
                                    <p class="border-b border-surface-variant/50 pb-2 text-label-md font-label-md font-bold text-on-surface">
                                        {{ \Illuminate\Support\Facades\Lang::has('admin.roles.areas.'.$area) ? __('admin.roles.areas.'.$area) : \Illuminate\Support\Str::headline($area) }}
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($perms as $perm)
                                            @php($action = explode('-', $perm, 2)[0])
                                            <label class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-surface-container-low px-3 py-1.5 text-label-md font-label-md text-on-surface transition-colors has-[:checked]:bg-tertiary-fixed/30 has-[:checked]:text-on-tertiary-fixed-variant has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-container {{ $readOnly ? 'cursor-not-allowed' : 'cursor-pointer hover:bg-surface-container' }}">
                                                <input type="checkbox" value="{{ $perm }}" wire:model="selectedPermissions" @disabled($readOnly)
                                                       class="h-4 w-4 rounded accent-emerald-brand focus:outline-none {{ $readOnly ? 'cursor-not-allowed' : '' }}">
                                                {{ Lang::has('admin.roles.actions.'.$action) ? __('admin.roles.actions.'.$action) : \Illuminate\Support\Str::headline($action) }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('selectedPermissions.*') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/60 pt-space-md">
                        @unless ($readOnly)
                            <button type="submit" wire:loading.attr="disabled" wire:target="store"
                                    class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-lg text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.roles.save') }}
                            </button>
                        @endunless
                        <button type="button" wire:click="cancelForm"
                                class="inline-flex h-11 items-center rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ __('admin.roles.cancel') }}</button>
                    </div>
                </form>
            @endif

            @if ($roles->isEmpty())
                <p class="text-title-md font-title-md text-on-surface">{{ __('admin.roles.empty') }}</p>
            @else
                <div class="overflow-x-auto rounded-card border border-surface-variant/60 bg-surface-container-lowest shadow-ambient">
                    <table class="w-full min-w-[560px] text-start text-body-md font-body-md">
                        <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                            <tr>
                                <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.roles.form_name') }}</th>
                                <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.roles.permissions_count') }}</th>
                                <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.roles.users_count') }}</th>
                                <th scope="col" class="px-space-md py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-variant/50">
                            @foreach ($roles as $role)
                                @php($isSystem = in_array($role->name, $undeletable, true))
                                <tr wire:key="role-{{ $role->id }}" class="hover:bg-surface-container-low/50">
                                    <td class="px-space-md py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-on-surface">{{ $roleLabel($role->name) }}</span>
                                            @if ($isSystem)
                                                <x-admin.pill tone="info" icon="verified_user">{{ __('admin.roles.system_role') }}</x-admin.pill>
                                            @endif
                                        </div>
                                        <span class="text-label-sm font-label-sm text-on-surface-variant" dir="ltr">{{ $role->name }}</span>
                                    </td>
                                    <td class="px-space-md py-3 tabular-nums">{{ number_format($role->permissions_count) }}</td>
                                    <td class="px-space-md py-3 tabular-nums">{{ number_format($role->users_count) }}</td>
                                    <td class="whitespace-nowrap px-space-md py-3 text-end">
                                        @if ($role->name !== 'super_admin' || $isSuper)
                                            <button type="button" wire:click="edit({{ $role->id }})"
                                                    class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $role->name === 'super_admin' ? 'visibility' : 'edit' }}</span>{{ __('admin.roles.edit') }}
                                            </button>
                                        @else
                                            <span class="text-label-sm text-on-surface-variant">{{ __('admin.roles.cannot_edit_super_admin') }}</span>
                                        @endif
                                        @unless ($isSystem)
                                            <button type="button" wire:click="delete({{ $role->id }})" wire:confirm="{{ __('admin.roles.delete_confirm') }}"
                                                    class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold text-error hover:bg-error-container/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>{{ __('admin.roles.delete') }}
                                            </button>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endcan
    </x-admin.panel>
</div>

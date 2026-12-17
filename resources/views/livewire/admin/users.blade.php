@php
    $me = auth()->id();
    $inputCls = 'h-11 w-full rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none';
    $labelCls = 'mb-1 block text-label-md font-label-md font-semibold text-on-surface-variant';
    $errCls = 'ring-2 ring-error';
    $btnPrimary = 'inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60';
    $btnGhost = 'inline-flex h-11 items-center rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container';
@endphp
{{--
    Admin Users. Component: App\Livewire\Admin\Users  (FUNCTIONAL scaffold; frontend-developer to polish)
    Staff mgmt props : $showForm, $editingId, $form_name, $form_email, $form_phone, $form_password(+_confirmation),
                       $selectedRoles (string[]), $resettingId, $reset_password(+_confirmation); view vars $assignableRoles (string[], only populated while $showForm), $actorIsSuper (bool)
    Actions          : create, edit(id), store (alias update), cancelForm, startResetPassword(id), resetPassword
    Flash            : created_msg, updated_msg, password_reset_msg
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.users.title')" :subtitle="__('admin.users.subtitle')" icon="group">
        @foreach (['created_msg', 'updated_msg', 'password_reset_msg'] as $flashKey)
            @if (session($flashKey))
                <div class="mb-space-md flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ session($flashKey) }}
                </div>
            @endif
        @endforeach

        @can('manage-staff')
            @unless ($showForm || $resettingId)
                <div class="mb-space-md flex justify-end">
                    <button type="button" wire:click="create" class="{{ $btnPrimary }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>{{ __('admin.users.new_staff') }}
                    </button>
                </div>
            @endunless

            @if ($showForm)
                <form wire:submit="store" aria-labelledby="staff-form-title"
                      class="mb-space-md flex flex-col gap-space-md rounded-card border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-ambient">
                    <h3 id="staff-form-title" class="flex items-center gap-2 text-title-md font-title-md font-bold text-on-surface">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $editingId ? 'edit' : 'person_add' }}</span>
                        {{ $editingId ? __('admin.users.edit_staff') : __('admin.users.create_staff') }}
                    </h3>
                    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                        <div>
                            <label class="{{ $labelCls }}" for="s-name">{{ __('admin.users.form_name') }}</label>
                            <input id="s-name" type="text" wire:model="form_name" class="{{ $inputCls }} @error('form_name') {{ $errCls }} @enderror">
                            @error('form_name') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $labelCls }}" for="s-email">{{ __('admin.users.form_email') }}</label>
                            <input id="s-email" type="email" dir="ltr" wire:model="form_email" class="{{ $inputCls }} @error('form_email') {{ $errCls }} @enderror">
                            @error('form_email') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $labelCls }}" for="s-phone">{{ __('admin.users.form_phone') }}</label>
                            <input id="s-phone" type="text" dir="ltr" wire:model="form_phone" class="{{ $inputCls }} @error('form_phone') {{ $errCls }} @enderror">
                            @error('form_phone') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    @unless ($editingId)
                        <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                            <div>
                                <label class="{{ $labelCls }}" for="s-pass">{{ __('admin.users.form_password') }}</label>
                                <input id="s-pass" type="password" autocomplete="new-password" dir="ltr" wire:model="form_password" class="{{ $inputCls }} @error('form_password') {{ $errCls }} @enderror">
                                @error('form_password') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $labelCls }}" for="s-pass2">{{ __('admin.users.form_password_confirm') }}</label>
                                <input id="s-pass2" type="password" autocomplete="new-password" dir="ltr" wire:model="form_password_confirmation" class="{{ $inputCls }}">
                            </div>
                        </div>
                    @endunless
                    <fieldset>
                        <legend class="{{ $labelCls }}">{{ __('admin.users.form_roles') }}</legend>
                        <p class="mb-1 text-label-sm text-on-surface-variant">{{ __('admin.users.select_roles') }}</p>
                        <div class="flex flex-wrap gap-space-sm">
                            @foreach ($assignableRoles as $roleName)
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl bg-surface-container-low px-3 py-1.5 text-label-md font-label-md font-semibold text-on-surface transition-colors hover:bg-surface-container has-[:checked]:bg-tertiary-fixed/30 has-[:checked]:text-on-tertiary-fixed-variant has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-container">
                                    <input type="checkbox" wire:model="selectedRoles" value="{{ $roleName }}" class="h-4 w-4 rounded accent-emerald-brand focus:outline-none">
                                    {{ \Illuminate\Support\Facades\Lang::has('admin.roles.names.'.$roleName) ? __('admin.roles.names.'.$roleName) : \Illuminate\Support\Str::headline($roleName) }}
                                </label>
                            @endforeach
                        </div>
                        @error('selectedRoles.*') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </fieldset>
                    <div class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/60 pt-space-md">
                        <button type="submit" wire:loading.attr="disabled" wire:target="store" class="{{ $btnPrimary }}">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.users.save') }}
                        </button>
                        <button type="button" wire:click="cancelForm" class="{{ $btnGhost }}">{{ __('admin.users.cancel') }}</button>
                    </div>
                </form>
            @endif

            @if ($resettingId)
                <form wire:submit="resetPassword" aria-labelledby="reset-form-title"
                      class="mb-space-md flex flex-col gap-space-md rounded-card border border-surface-variant/60 bg-surface-container-lowest p-space-md shadow-ambient">
                    <h3 id="reset-form-title" class="flex items-center gap-2 text-title-md font-title-md font-bold text-on-surface">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_reset</span>{{ __('admin.users.reset_password') }}
                    </h3>
                    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2">
                        <div>
                            <label class="{{ $labelCls }}" for="r-pass">{{ __('admin.users.form_password') }}</label>
                            <input id="r-pass" type="password" autocomplete="new-password" dir="ltr" wire:model="reset_password" class="{{ $inputCls }} @error('reset_password') {{ $errCls }} @enderror">
                            @error('reset_password') <p class="mt-1 text-label-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $labelCls }}" for="r-pass2">{{ __('admin.users.form_password_confirm') }}</label>
                            <input id="r-pass2" type="password" autocomplete="new-password" dir="ltr" wire:model="reset_password_confirmation" class="{{ $inputCls }}">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-space-sm border-t border-surface-variant/60 pt-space-md">
                        <button type="submit" wire:loading.attr="disabled" wire:target="resetPassword" class="{{ $btnPrimary }}">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>{{ __('admin.users.save') }}
                        </button>
                        <button type="button" wire:click="cancelForm" class="{{ $btnGhost }}">{{ __('admin.users.cancel') }}</button>
                    </div>
                </form>
            @endif
        @endcan

        <div class="mb-space-md flex flex-col gap-space-sm rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-sm">
            <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="relative sm:col-span-2">
                    <span class="material-symbols-outlined pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-[20px] text-outline" aria-hidden="true">search</span>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin.users.search_placeholder') }}" aria-label="{{ __('admin.users.search_placeholder') }}"
                           class="h-11 w-full rounded-xl bg-surface-container-low px-3 ps-10 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                </div>
                <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="role" :aria-label="__('admin.users.roles')" :searchable="false"
                    :placeholder="__('admin.users.all_roles')"
                    :options="[['value' => '', 'label' => __('admin.users.all_roles')], ['value' => 'buyer', 'label' => __('admin.users.role_buyer')], ['value' => 'seller', 'label' => __('admin.users.role_seller')], ['value' => 'admin', 'label' => __('admin.users.role_admin')]]" />
                <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="status" :aria-label="__('admin.users.status')" :searchable="false"
                    :placeholder="__('admin.users.all_statuses')"
                    :options="[['value' => '', 'label' => __('admin.users.all_statuses')], ['value' => 'active', 'label' => __('admin.users.status_active')], ['value' => 'blocked', 'label' => __('admin.users.status_blocked')]]" />
            </div>
            <div class="flex items-center justify-between gap-space-sm">
                <span class="text-label-md font-label-md text-on-surface-variant">{{ number_format($users->total()) }}</span>
                <button type="button" wire:click="clearFilters"
                        class="inline-flex h-11 items-center justify-center gap-1 rounded-xl bg-surface-container px-space-md text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_alt_off</span>{{ __('admin.filters.clear') }}
                </button>
            </div>
        </div>

        @if ($users->isEmpty())
            <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">group_off</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.users.no_results') }}</p>
            </div>
        @else
        <div class="overflow-x-auto rounded-card border border-surface-variant/60 bg-surface-container-lowest shadow-ambient">
            <table class="w-full text-start text-body-md font-body-md">
                <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                    <tr>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.name') }}</th>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.roles') }}</th>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.status') }}</th>
                        <th scope="col" class="px-space-md py-3"><span class="sr-only">{{ __('admin.users.edit_staff') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant/50">
                    @foreach ($users as $user)
                        @php($isMe = $user->id === $me)
                        {{-- Moderation split by target: staff rows need manage-staff, customer rows need manage-users. --}}
                        @php($canModerate = $user->is_admin ? auth()->user()->can('manage-staff') : auth()->user()->can('manage-users'))
                        <tr class="hover:bg-surface-container-low/50">
                            <td class="px-space-md py-3">
                                <div class="flex flex-col">
                                    <span class="font-semibold text-on-surface">{{ $user->name }}</span>
                                    <span class="text-label-sm font-label-sm text-on-surface-variant" dir="ltr">{{ $user->email }}</span>
                                </div>
                            </td>
                            <td class="px-space-md py-3">
                                <div class="flex flex-wrap gap-1.5" @if($isMe) title="{{ __('admin.users.self_note') }}" @endif>
                                    @foreach (['is_buyer' => 'buyer', 'is_seller' => 'seller', 'is_admin' => 'admin'] as $flag => $labelKey)
                                        @if ($canModerate && ($flag !== 'is_admin' || auth()->user()->can('manage-staff')))
                                        <button wire:click="toggleFlag({{ $user->id }}, '{{ $flag }}')" @disabled($isMe)
                                                class="rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold transition-colors disabled:opacity-60 {{ $user->$flag ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                            {{ __('admin.users.'.$labelKey) }}
                                        </button>
                                        @else
                                        <span
                                                class="rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold transition-colors disabled:opacity-60 {{ $user->$flag ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                            {{ __('admin.users.'.$labelKey) }}
                                        </span>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-space-md py-3">
                                <div class="flex items-center gap-space-sm">
                                    <x-admin.pill :tone="$user->status === 'active' ? 'success' : 'error'">
                                        {{ $user->status === 'active' ? __('admin.users.active') : __('admin.users.blocked') }}
                                    </x-admin.pill>
                                    @unless ($isMe)
                                        @if ($canModerate)
                                        <button wire:click="toggleStatus({{ $user->id }})" class="text-label-md font-label-md font-semibold text-secondary-container hover:underline">
                                            {{ $user->status === 'active' ? __('admin.users.block') : __('admin.users.unblock') }}
                                        </button>
                                        @endif
                                    @endunless
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-space-md py-3 text-end">
                                @can('manage-staff')
                                    @if ($user->is_admin && ($actorIsSuper || ! $user->hasRole(\App\Models\User::SUPER_ADMIN_ROLE)))
                                        <button type="button" wire:click="edit({{ $user->id }})" class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>{{ __('admin.users.edit_staff') }}
                                        </button>
                                        <button type="button" wire:click="startResetPassword({{ $user->id }})" class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock_reset</span>{{ __('admin.users.reset_password') }}
                                        </button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if ($users->hasPages())
            <div class="mt-space-md">{{ $users->links() }}</div>
        @endif
    </x-admin.panel>
</div>

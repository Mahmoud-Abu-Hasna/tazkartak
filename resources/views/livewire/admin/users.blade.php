@php($me = auth()->id())
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.users.title')" :subtitle="__('admin.users.subtitle')" icon="group">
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
        <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
            <table class="w-full text-start text-body-md font-body-md">
                <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                    <tr>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.name') }}</th>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.roles') }}</th>
                        <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.users.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant/50">
                    @foreach ($users as $user)
                        @php($isMe = $user->id === $me)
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
                                        @can('manage-staff')
                                        <button wire:click="toggleFlag({{ $user->id }}, '{{ $flag }}')" @disabled($isMe)
                                                class="rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold transition-colors disabled:opacity-60 {{ $user->$flag ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                            {{ __('admin.users.'.$labelKey) }}
                                        </button>
                                        @else
                                        <span
                                                class="rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold transition-colors disabled:opacity-60 {{ $user->$flag ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                            {{ __('admin.users.'.$labelKey) }}
                                        </span>
                                        @endcan
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-space-md py-3">
                                <div class="flex items-center gap-space-sm">
                                    <x-admin.pill :tone="$user->status === 'active' ? 'success' : 'error'">
                                        {{ $user->status === 'active' ? __('admin.users.active') : __('admin.users.blocked') }}
                                    </x-admin.pill>
                                    @unless ($isMe)
                                        @can('manage-staff')
                                        <button wire:click="toggleStatus({{ $user->id }})" class="text-label-md font-label-md font-semibold text-secondary-container hover:underline">
                                            {{ $user->status === 'active' ? __('admin.users.block') : __('admin.users.unblock') }}
                                        </button>
                                        @endcan
                                    @endunless
                                </div>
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

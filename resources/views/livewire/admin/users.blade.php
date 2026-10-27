@php($me = auth()->id())
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.users.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.users.subtitle') }}</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-surface-variant/60 bg-surface-container-lowest shadow-sm">
        <div class="overflow-x-auto">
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
                                        <button wire:click="toggleFlag({{ $user->id }}, '{{ $flag }}')" @disabled($isMe)
                                                class="rounded-full px-2.5 py-1 text-label-sm font-label-sm font-bold transition-colors disabled:opacity-60 {{ $user->$flag ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high' }}">
                                            {{ __('admin.users.'.$labelKey) }}
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-space-md py-3">
                                <div class="flex items-center gap-space-sm">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold {{ $user->status === 'active' ? 'bg-surface-container-high text-on-tertiary-fixed-variant' : 'bg-error-container text-on-error-container' }}">
                                        {{ $user->status === 'active' ? __('admin.users.active') : __('admin.users.blocked') }}
                                    </span>
                                    @unless ($isMe)
                                        <button wire:click="toggleStatus({{ $user->id }})" class="text-label-md font-label-md font-semibold text-secondary-container hover:underline">
                                            {{ $user->status === 'active' ? __('admin.users.block') : __('admin.users.unblock') }}
                                        </button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

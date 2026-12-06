{{--
    Admin Contact messages inbox. Component: App\Livewire\Admin\ContactMessages (FUNCTIONAL scaffold; frontend-developer to polish)
    View vars : $messages (paginator of ContactMessage w/ handler), $viewing (ContactMessage|null)
    Props     : $filter ('open'|'handled'|''), $viewingId
    Actions   : view(id), close, markHandled(id)
--}}
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.contact_messages.title')" :subtitle="__('admin.contact_messages.subtitle')" icon="mail">
        @if (session('admin_status'))
            <div class="mb-space-md flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
            </div>
        @endif

        <div class="mb-space-md">
            <x-form.select height="h-11" wire:model.live="filter" :aria-label="__('admin.contact_messages.filter')">
                <option value="open">{{ __('admin.contact_messages.filter_open') }}</option>
                <option value="handled">{{ __('admin.contact_messages.filter_handled') }}</option>
                <option value="">{{ __('admin.contact_messages.filter_all') }}</option>
            </x-form.select>
        </div>

        @if ($viewing)
            <div class="mb-space-md flex flex-col gap-space-sm rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md">
                <div class="flex items-start justify-between gap-space-sm">
                    <div>
                        <p class="text-title-md font-title-md font-bold text-on-surface">{{ __('pages.contact.subjects.'.$viewing->subject) }}</p>
                        <p class="text-label-md text-on-surface-variant" dir="ltr">{{ $viewing->reference }} · {{ $viewing->created_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <button type="button" wire:click="close" class="text-label-md font-semibold text-secondary-container hover:underline">{{ __('admin.contact_messages.close') }}</button>
                </div>
                <dl class="grid grid-cols-1 gap-space-xs text-body-md sm:grid-cols-3">
                    <div><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.from') }}</dt><dd>{{ $viewing->name }}</dd></div>
                    <div><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.email') }}</dt><dd dir="ltr">{{ $viewing->email }}</dd></div>
                    <div><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.phone') }}</dt><dd dir="ltr">{{ $viewing->phone ?: '—' }}</dd></div>
                </dl>
                <p class="whitespace-pre-line rounded-xl bg-surface-container-low p-space-sm text-body-md text-on-surface">{{ $viewing->message }}</p>
                @if ($viewing->is_handled)
                    <p class="text-label-md text-on-surface-variant">{{ __('admin.contact_messages.handled_by', ['name' => $viewing->handler?->name ?? '—', 'at' => $viewing->handled_at?->format('Y-m-d H:i')]) }}</p>
                @else
                    <div><button type="button" wire:click="markHandled({{ $viewing->id }})" class="inline-flex h-11 items-center rounded-xl bg-primary-container px-space-md text-label-md font-bold text-on-primary">{{ __('admin.contact_messages.mark_handled') }}</button></div>
                @endif
            </div>
        @endif

        @if ($messages->isEmpty())
            <p class="p-space-lg text-center text-body-md text-on-surface-variant">{{ __('admin.contact_messages.empty') }}</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
                <table class="w-full text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md text-on-surface-variant">
                        <tr>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.reference') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.from') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.subject') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.state') }}</th>
                            <th class="px-space-md py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant/50">
                        @foreach ($messages as $m)
                            <tr wire:key="msg-{{ $m->id }}" class="hover:bg-surface-container-low/50">
                                <td class="px-space-md py-3" dir="ltr">{{ $m->reference }}</td>
                                <td class="px-space-md py-3"><span class="font-semibold">{{ $m->name }}</span><span class="block text-label-sm text-on-surface-variant" dir="ltr">{{ $m->email }}</span></td>
                                <td class="px-space-md py-3">
                                    {{ __('pages.contact.subjects.'.$m->subject) }}
                                    @if ($m->is_high_priority)<x-admin.pill tone="error">{{ __('admin.contact_messages.priority') }}</x-admin.pill>@endif
                                </td>
                                <td class="px-space-md py-3"><x-admin.pill :tone="$m->is_handled ? 'success' : 'warn'">{{ $m->is_handled ? __('admin.contact_messages.filter_handled') : __('admin.contact_messages.filter_open') }}</x-admin.pill></td>
                                <td class="px-space-md py-3 text-end">
                                    <button type="button" wire:click="view({{ $m->id }})" class="text-label-md font-semibold text-secondary-container hover:underline">{{ __('admin.contact_messages.read') }}</button>
                                    @unless ($m->is_handled)
                                        <button type="button" wire:click="markHandled({{ $m->id }})" class="ms-space-sm text-label-md font-semibold text-secondary-container hover:underline">{{ __('admin.contact_messages.mark_handled') }}</button>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-space-md">{{ $messages->links() }}</div>
        @endif
    </x-admin.panel>
</div>

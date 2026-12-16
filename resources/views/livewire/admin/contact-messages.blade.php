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
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ session('admin_status') }}
            </div>
        @endif

        <div class="mb-space-md flex items-center gap-space-sm">
            <span class="material-symbols-outlined text-[20px] text-on-surface-variant" aria-hidden="true">filter_list</span>
            <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="filter" :aria-label="__('admin.contact_messages.filter')" :searchable="false"
                :placeholder="__('admin.contact_messages.filter_all')"
                :options="[['value' => 'open', 'label' => __('admin.contact_messages.filter_open')], ['value' => 'handled', 'label' => __('admin.contact_messages.filter_handled')], ['value' => '', 'label' => __('admin.contact_messages.filter_all')]]" />
        </div>

        @if ($viewing)
            <section role="region" aria-labelledby="msg-detail-title"
                     class="mb-space-md flex flex-col gap-space-md rounded-xl border border-surface-variant/60 border-s-4 {{ $viewing->is_handled ? 'border-s-on-tertiary-container' : 'border-s-secondary-container' }} bg-surface-container-lowest p-space-md shadow-ambient">
                <div class="flex items-start justify-between gap-space-sm">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 id="msg-detail-title" class="text-title-md font-title-md font-bold text-on-surface">{{ __('pages.contact.subjects.'.$viewing->subject) }}</h3>
                            @if ($viewing->is_high_priority)<x-admin.pill tone="error" icon="priority_high">{{ __('admin.contact_messages.priority') }}</x-admin.pill>@endif
                            <x-admin.pill :tone="$viewing->is_handled ? 'success' : 'warn'" :icon="$viewing->is_handled ? 'task_alt' : 'mark_email_unread'">{{ $viewing->is_handled ? __('admin.contact_messages.filter_handled') : __('admin.contact_messages.filter_open') }}</x-admin.pill>
                        </div>
                        <p class="mt-1 text-label-md text-on-surface-variant" dir="ltr"><span class="sr-only">{{ __('admin.contact_messages.reference') }}: </span>{{ $viewing->reference }} · {{ $viewing->created_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <button type="button" wire:click="close"
                            class="inline-flex h-9 shrink-0 items-center gap-1 rounded-lg px-2 text-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>{{ __('admin.contact_messages.close') }}
                    </button>
                </div>
                <dl class="grid grid-cols-1 gap-space-sm rounded-xl bg-surface-container-low p-space-sm text-body-md sm:grid-cols-3">
                    <div class="min-w-0"><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.from') }}</dt><dd class="truncate font-semibold text-on-surface">{{ $viewing->name }}</dd></div>
                    <div class="min-w-0"><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.email') }}</dt><dd class="truncate text-start" dir="ltr"><a href="mailto:{{ $viewing->email }}" class="text-secondary-container hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">{{ $viewing->email }}</a></dd></div>
                    <div class="min-w-0"><dt class="text-label-sm text-on-surface-variant">{{ __('admin.contact_messages.phone') }}</dt><dd class="truncate text-start" dir="ltr">{{ $viewing->phone ?: '—' }}</dd></div>
                </dl>
                <p class="max-w-prose whitespace-pre-line break-words text-body-md leading-relaxed text-on-surface">{{ $viewing->message }}</p>
                @if ($viewing->is_handled)
                    <p class="flex items-center gap-2 border-t border-surface-variant/60 pt-space-sm text-label-md text-on-tertiary-fixed-variant">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span>
                        {{ __('admin.contact_messages.handled_by', ['name' => $viewing->handler?->name ?? '—', 'at' => $viewing->handled_at?->format('Y-m-d H:i')]) }}
                    </p>
                @else
                    @can('manage-contact-messages')
                    <div class="border-t border-surface-variant/60 pt-space-sm">
                        <button type="button" wire:click="markHandled({{ $viewing->id }})" wire:loading.attr="disabled" wire:target="markHandled({{ $viewing->id }})"
                                class="inline-flex h-11 items-center gap-1 rounded-xl bg-primary-container px-space-lg text-label-md font-bold text-on-primary hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container focus-visible:ring-offset-2 disabled:opacity-60">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">task_alt</span>{{ __('admin.contact_messages.mark_handled') }}
                        </button>
                    </div>
                    @endcan
                @endif
            </section>
        @endif

        @if ($messages->isEmpty())
            <div class="flex flex-col items-center gap-space-xs rounded-xl border border-dashed border-outline-variant bg-surface-container-low px-space-md py-space-xl text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full {{ $filter === 'open' ? 'bg-tertiary-fixed/30 text-on-tertiary-fixed-variant' : 'bg-primary-container/10 text-primary-container' }}">
                    <span class="material-symbols-outlined text-[30px]" aria-hidden="true">{{ $filter === 'open' ? 'mark_email_read' : 'inbox' }}</span>
                </span>
                <p class="text-title-md font-title-md text-on-surface">{{ __('admin.contact_messages.empty') }}</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
                <table class="w-full min-w-[760px] text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.from') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.subject') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.reference') }}</th>
                            <th scope="col" class="px-space-md py-3 text-start font-semibold">{{ __('admin.contact_messages.state') }}</th>
                            <th scope="col" class="px-space-md py-3"><span class="sr-only">{{ __('admin.contact_messages.read') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant/50">
                        @foreach ($messages as $m)
                            <tr wire:key="msg-{{ $m->id }}" class="hover:bg-surface-container-low/50 {{ $viewingId === $m->id ? 'bg-surface-container-low' : '' }}">
                                <td class="px-space-md py-3">
                                    <span class="flex items-center gap-2">
                                        @unless ($m->is_handled)<span class="h-2 w-2 shrink-0 rounded-full bg-secondary-container" aria-hidden="true"></span>@endunless
                                        <span class="min-w-0">
                                            <span class="block truncate {{ $m->is_handled ? 'font-medium text-on-surface-variant' : 'font-bold text-on-surface' }}">{{ $m->name }}</span>
                                            <span class="block truncate text-start text-label-sm text-on-surface-variant" dir="ltr">{{ $m->email }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-space-md py-3">
                                    <span class="{{ $m->is_handled ? '' : 'font-semibold' }}">{{ __('pages.contact.subjects.'.$m->subject) }}</span>
                                    @if ($m->is_high_priority)<x-admin.pill tone="error" icon="priority_high" class="ms-1">{{ __('admin.contact_messages.priority') }}</x-admin.pill>@endif
                                </td>
                                <td class="px-space-md py-3 text-label-md text-on-surface-variant">
                                    <span class="block text-start" dir="ltr">{{ $m->reference }}</span>
                                    <span class="block text-start" dir="ltr">{{ $m->created_at?->format('Y-m-d H:i') }}</span>
                                </td>
                                <td class="px-space-md py-3"><x-admin.pill :tone="$m->is_handled ? 'success' : 'warn'" :icon="$m->is_handled ? 'task_alt' : 'mark_email_unread'">{{ $m->is_handled ? __('admin.contact_messages.filter_handled') : __('admin.contact_messages.filter_open') }}</x-admin.pill></td>
                                <td class="px-space-md py-3 text-end">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="view({{ $m->id }})"
                                                class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-semibold text-secondary-container hover:bg-secondary-fixed/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">drafts</span>{{ __('admin.contact_messages.read') }}
                                        </button>
                                        @unless ($m->is_handled)
                                            @can('manage-contact-messages')
                                            <button type="button" wire:click="markHandled({{ $m->id }})"
                                                    class="inline-flex h-9 items-center gap-1 rounded-lg px-2 text-label-md font-semibold text-on-tertiary-fixed-variant hover:bg-tertiary-fixed/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">task_alt</span>{{ __('admin.contact_messages.mark_handled') }}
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
            <div class="mt-space-md">{{ $messages->links() }}</div>
        @endif
    </x-admin.panel>
</div>

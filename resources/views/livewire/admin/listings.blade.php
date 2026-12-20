@php
    $locale = app()->getLocale();
    $statusTone = ['pending_review' => 'warn', 'accepted' => 'success', 'rejected' => 'error', 'sold' => 'info', 'withdrawn' => 'neutral'];
@endphp
<div class="flex flex-col gap-space-md">
    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    <x-admin.panel :title="__('admin.listings.title')" :subtitle="__('admin.listings.subtitle')" icon="inventory_2">
        <x-admin.hint class="mb-space-md">{{ __('admin.listings.hint') }}</x-admin.hint>
        <x-admin.filter-bar :countries="$countries" :cities="$cities" :venues="$venues">
            <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="statusFilter" :aria-label="__('admin.filters.all_statuses')" :searchable="false"
                :placeholder="__('admin.filters.all_statuses')"
                :options="array_merge([['value' => '', 'label' => __('admin.filters.all_statuses')]], array_map(fn ($s) => ['value' => $s, 'label' => __('dashboard.status.'.$s)], ['pending_review', 'accepted', 'rejected', 'sold', 'withdrawn']))" />

        </x-admin.filter-bar>

        @if ($listings->isEmpty())
            <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">inventory_2</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.listings.empty') }}</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-surface-variant/60">
                <table class="w-full text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                        <tr>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.event') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.seller') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.sector') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.qty') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.price') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.submitted') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.events.status') }}</th>
                            <th class="px-space-md py-3 text-end font-semibold"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant/50">
                        @foreach ($listings as $listing)
                            <tr class="hover:bg-surface-container-low/50">
                                <td class="px-space-md py-3">
                                    <div class="flex flex-col">
                                        <span class="font-semibold text-on-surface">{{ $listing->event?->matchTitle }}</span>
                                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $listing->event?->venue?->name }} · {{ $listing->event?->country?->code }}</span>
                                    </div>
                                </td>
                                <td class="px-space-md py-3 text-on-surface-variant">{{ $listing->seller?->name }}</td>
                                <td class="px-space-md py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-lowest px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-surface"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $listing->sector?->color ?? '#241442' }}" aria-hidden="true"></span>{{ $listing->sector?->code }}</span>
                                    @if ($listing->is_adjacent && $listing->quantity > 1)
                                        <span class="ms-1 text-label-sm font-label-sm text-on-tertiary-fixed-variant">· {{ __('admin.listings.adjacent') }}</span>
                                    @endif
                                </td>
                                <td class="px-space-md py-3 text-on-surface">{{ $listing->quantity }}</td>
                                <td class="px-space-md py-3 font-semibold text-on-surface">{{ $listing->price()->format($locale) }}</td>
                                <td class="px-space-md py-3 text-label-sm font-label-sm text-on-surface-variant">{{ $listing->created_at?->isoFormat('D MMM YYYY') }}</td>
                                <td class="px-space-md py-3">
                                    <x-admin.pill :tone="$statusTone[$listing->status] ?? 'neutral'">{{ __('dashboard.status.'.$listing->status) }}</x-admin.pill>
                                </td>
                                <td class="px-space-md py-3">
                                    <div class="flex items-center justify-end gap-space-xs">
                                        @if ($listing->pdf_path)
                                            <a href="{{ route('tickets.download', $listing->id) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-2.5 py-1.5 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest">
                                                <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>{{ __('admin.listings.view_pdf') }}
                                            </a>
                                        @endif
                                        @if ($listing->status === 'pending_review')
                                            @can('manage-listings')
                                            <button wire:click="accept({{ $listing->id }})" title="{{ __('admin.listings.accept_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-on-tertiary-container px-3 py-1.5 text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110">
                                                <span class="material-symbols-outlined text-[18px]">check</span>{{ __('admin.listings.accept') }}
                                            </button>
                                            <button wire:click="startReject({{ $listing->id }})" title="{{ __('admin.listings.reject_help') }}" class="inline-flex items-center gap-1 rounded-lg bg-error-container px-3 py-1.5 text-label-md font-label-md font-bold text-on-error-container hover:brightness-105">
                                                <span class="material-symbols-outlined text-[18px]">close</span>{{ __('admin.listings.reject') }}
                                            </button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($listings->hasPages())
            <div class="mt-space-md">{{ $listings->links() }}</div>
        @endif
    </x-admin.panel>

    {{-- Reject modal --}}
    @if ($rejectingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-primary/50 p-margin-mobile" wire:key="reject-modal">
            <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-ambient-lg">
                <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.listings.reject_title') }}</h3>
                <textarea wire:model="rejectReason" rows="3" placeholder="{{ __('admin.listings.reject_ph') }}"
                          class="w-full rounded-xl bg-surface-container-low p-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-error focus:outline-none @error('rejectReason') ring-2 ring-error @enderror"></textarea>
                @error('rejectReason') <p class="mt-1 text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                <div class="mt-space-md flex items-center justify-end gap-space-sm">
                    <button wire:click="cancelReject" class="rounded-xl bg-surface-container px-space-md py-2 text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high">{{ __('admin.listings.cancel') }}</button>
                    <button wire:click="reject" class="rounded-xl bg-error px-space-md py-2 text-label-md font-label-md font-bold text-on-error hover:brightness-110">{{ __('admin.listings.confirm_reject') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>

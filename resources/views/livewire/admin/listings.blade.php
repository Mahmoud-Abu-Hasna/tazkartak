@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    <div class="flex flex-col gap-0.5">
        <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.listings.title') }}</h2>
        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.listings.subtitle') }}</p>
    </div>

    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-surface-variant/60 bg-surface-container-lowest shadow-sm">
        @if ($listings->isEmpty())
            <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                <span class="material-symbols-outlined text-[40px] text-outline">inventory_2</span>
                <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.listings.empty') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-body-md font-body-md">
                    <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                        <tr>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.event') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.seller') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.sector') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.qty') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.price') }}</th>
                            <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.listings.submitted') }}</th>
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
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-white" style="background: {{ $listing->sector?->color ?? '#241442' }}">{{ $listing->sector?->code }}</span>
                                    @if ($listing->is_adjacent && $listing->quantity > 1)
                                        <span class="ms-1 text-label-sm font-label-sm text-on-tertiary-fixed-variant">· {{ __('admin.listings.adjacent') }}</span>
                                    @endif
                                </td>
                                <td class="px-space-md py-3 text-on-surface">{{ $listing->quantity }}</td>
                                <td class="px-space-md py-3 font-semibold text-on-surface">{{ $listing->price()->format($locale) }}</td>
                                <td class="px-space-md py-3 text-label-sm font-label-sm text-on-surface-variant">{{ $listing->created_at?->isoFormat('D MMM YYYY') }}</td>
                                <td class="px-space-md py-3">
                                    <div class="flex items-center justify-end gap-space-xs">
                                        @if ($listing->pdf_path)
                                            <a href="{{ route('tickets.download', $listing->id) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-2.5 py-1.5 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest">
                                                <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>{{ __('admin.listings.view_pdf') }}
                                            </a>
                                        @endif
                                        <button wire:click="accept({{ $listing->id }})" class="inline-flex items-center gap-1 rounded-lg bg-on-tertiary-container px-3 py-1.5 text-label-md font-label-md font-bold text-on-tertiary hover:brightness-110">
                                            <span class="material-symbols-outlined text-[18px]">check</span>{{ __('admin.listings.accept') }}
                                        </button>
                                        <button wire:click="startReject({{ $listing->id }})" class="inline-flex items-center gap-1 rounded-lg bg-error-container px-3 py-1.5 text-label-md font-label-md font-bold text-on-error-container hover:brightness-105">
                                            <span class="material-symbols-outlined text-[18px]">close</span>{{ __('admin.listings.reject') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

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

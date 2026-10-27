@php($locale = app()->getLocale())
<div class="flex flex-col gap-space-md">
    <div class="flex items-center justify-between gap-space-sm">
        <div class="flex flex-col gap-0.5">
            <h2 class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ __('admin.events.title') }}</h2>
            <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.events.subtitle') }}</p>
        </div>
        @if ($editingId === null)
            <button wire:click="create" class="inline-flex items-center gap-1 rounded-xl bg-primary-container px-space-md py-2.5 text-title-md font-title-md text-on-primary hover:bg-primary">
                <span class="material-symbols-outlined text-[20px]">add</span>{{ __('admin.events.new') }}
            </button>
        @else
            <button wire:click="cancel" class="inline-flex items-center gap-1 rounded-xl bg-surface-container px-space-md py-2.5 text-title-md font-title-md text-primary hover:bg-surface-container-high">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>{{ __('admin.events.back') }}
            </button>
        @endif
    </div>

    @if (session('admin_status'))
        <div class="flex items-center gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('admin_status') }}
        </div>
    @endif

    @if ($editingId === null)
        {{-- LIST --}}
        <div class="overflow-hidden rounded-2xl border border-surface-variant/60 bg-surface-container-lowest shadow-sm">
            @if ($events->isEmpty())
                <div class="p-space-xl text-center text-body-md font-body-md text-on-surface-variant">{{ __('admin.events.empty') }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-body-md font-body-md">
                        <thead class="border-b border-surface-variant/60 bg-surface-container-low text-label-md font-label-md text-on-surface-variant">
                            <tr>
                                <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.events.title') }}</th>
                                <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.events.country') }}</th>
                                <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.events.starts_at') }}</th>
                                <th class="px-space-md py-3 text-start font-semibold">{{ __('admin.events.status') }}</th>
                                <th class="px-space-md py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-variant/50">
                            @foreach ($events as $ev)
                                <tr class="hover:bg-surface-container-low/50">
                                    <td class="px-space-md py-3 font-semibold text-on-surface">{{ $ev->title }}</td>
                                    <td class="px-space-md py-3 text-on-surface-variant">{{ $ev->country?->flag }} {{ $ev->country?->code }}</td>
                                    <td class="px-space-md py-3 text-label-sm font-label-sm text-on-surface-variant">{{ $ev->starts_at?->isoFormat('D MMM YYYY') }}</td>
                                    <td class="px-space-md py-3">
                                        <span class="rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold {{ $ev->status === 'published' ? 'bg-surface-container-high text-on-tertiary-fixed-variant' : 'bg-surface-container text-on-surface-variant' }}">{{ __('admin.events.'.$ev->status) }}</span>
                                    </td>
                                    <td class="px-space-md py-3 text-end">
                                        <button wire:click="edit({{ $ev->id }})" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-3 py-1.5 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>{{ __('admin.events.edit') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        {{-- FORM --}}
        <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm">
            <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2">
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.title_ar') }}</label>
                    <input wire:model="title_ar" dir="rtl" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('title_ar') ring-2 ring-error @enderror">
                    @error('title_ar') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.title_en') }}</label>
                    <input wire:model="title_en" dir="ltr" class="h-11 rounded-xl bg-surface-container-low px-3 text-left text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('title_en') ring-2 ring-error @enderror">
                    @error('title_en') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.category') }}</label>
                    <select wire:model="event_category_id" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('event_category_id') ring-2 ring-error @enderror">
                        <option value="">—</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                    @error('event_category_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.venue') }}</label>
                    <select wire:model="venue_id" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('venue_id') ring-2 ring-error @enderror">
                        <option value="">—</option>
                        @foreach ($venues as $v)<option value="{{ $v->id }}">{{ $v->name }} · {{ $v->city?->name }} ({{ $v->city?->country?->code }})</option>@endforeach
                    </select>
                    @error('venue_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.starts_at') }}</label>
                    <input wire:model="starts_at" type="datetime-local" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('starts_at') ring-2 ring-error @enderror">
                    @error('starts_at') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end gap-space-md">
                    <div class="flex flex-1 flex-col gap-space-xs">
                        <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.status') }}</label>
                        <select wire:model="status" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none">
                            <option value="draft">{{ __('admin.events.draft') }}</option>
                            <option value="published">{{ __('admin.events.published') }}</option>
                        </select>
                    </div>
                    <label class="flex h-11 cursor-pointer items-center gap-2 rounded-xl bg-surface-container-low px-3">
                        <input type="checkbox" wire:model="is_featured" class="h-5 w-5 rounded accent-secondary-container">
                        <span class="text-body-md font-body-md text-on-surface">{{ __('admin.events.featured') }}</span>
                    </label>
                </div>
            </div>
            <div class="flex items-center gap-space-sm">
                <button wire:click="save" class="inline-flex items-center gap-1 rounded-xl bg-secondary-container px-space-lg py-2.5 text-title-md font-title-md font-bold text-on-secondary hover:bg-secondary">
                    <span class="material-symbols-outlined text-[20px]">save</span>{{ __('admin.events.save') }}
                </button>
            </div>
        </div>

        {{-- SECTORS (existing event only) --}}
        @if ($event)
            <div class="flex flex-col gap-space-md rounded-2xl border border-surface-variant/60 bg-surface-container-lowest p-space-lg shadow-sm">
                <div class="flex flex-col gap-0.5">
                    <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('admin.events.sectors') }}</h3>
                    <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.events.sectors_hint') }}</p>
                </div>

                <div class="flex flex-col gap-space-xs">
                    @foreach ($event->sectors->sortBy('sort_order') as $s)
                        <div class="flex items-center gap-space-sm rounded-xl bg-surface-container-low p-space-sm">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-white" style="background: {{ $s->color }}">{{ $s->code }}</span>
                            <span class="flex-1 text-body-md font-body-md text-on-surface">{{ $s->name }}</span>
                            <span class="text-label-md font-label-md text-on-surface-variant">{{ $s->basePrice()?->format($locale) }} · {{ $s->capacity }}</span>
                            <button wire:click="deleteSector({{ $s->id }})" class="text-error hover:underline"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                        </div>
                    @endforeach
                </div>

                {{-- add sector --}}
                <div class="grid grid-cols-2 gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-md sm:grid-cols-6">
                    <input wire:model="newSector.code" placeholder="{{ __('admin.events.code') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <input wire:model="newSector.name_ar" dir="rtl" placeholder="{{ __('admin.events.sector_name_ar') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <input wire:model="newSector.name_en" dir="ltr" placeholder="{{ __('admin.events.sector_name_en') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-left text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <input wire:model="newSector.color" type="color" class="h-10 w-full rounded-lg bg-surface-container-low">
                    <input wire:model="newSector.base_price" type="number" step="0.01" min="0" placeholder="{{ __('admin.events.base_price') }}" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                    <button wire:click="addSector" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary-container px-2 text-label-md font-label-md font-bold text-on-primary hover:bg-primary">
                        <span class="material-symbols-outlined text-[18px]">add</span>{{ __('admin.events.add_sector') }}
                    </button>
                </div>
                @error('newSector.code') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                @error('newSector.base_price') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
            </div>
        @endif
    @endif
</div>

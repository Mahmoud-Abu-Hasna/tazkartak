@php
    $locale = app()->getLocale();
@endphp
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.events.title')" :subtitle="__('admin.events.subtitle')" icon="event">
        <x-slot:actions>
        @if ($editingId === null)
            @can('manage-events')
            <button wire:click="create" class="inline-flex items-center gap-1 rounded-xl bg-primary-container px-space-md py-2.5 text-title-md font-title-md text-on-primary hover:bg-primary">
                <span class="material-symbols-outlined text-[20px]">add</span>{{ __('admin.events.new') }}
            </button>
            @endcan
        @else
            <button wire:click="cancel" class="inline-flex items-center gap-1 rounded-xl bg-surface-container px-space-md py-2.5 text-title-md font-title-md text-primary hover:bg-surface-container-high">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>{{ __('admin.events.back') }}
            </button>
        @endif
        </x-slot:actions>

    <div class="flex flex-col gap-space-md">
    @if (session('admin_status'))
        <div class="flex items-start gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md leading-relaxed text-on-tertiary-fixed-variant" role="status">
            <span class="material-symbols-outlined shrink-0 text-[18px]" aria-hidden="true">check_circle</span><span class="min-w-0">{{ session('admin_status') }}</span>
        </div>
    @endif
    @if (session('admin_error'))
        <div class="flex items-start gap-2 rounded-xl border border-error/30 bg-error-container/40 px-space-md py-space-sm text-label-md font-label-md leading-relaxed text-on-error-container" role="alert">
            <span class="material-symbols-outlined shrink-0 text-[18px]" aria-hidden="true">error</span><span class="min-w-0">{{ session('admin_error') }}</span>
        </div>
    @endif

    @if ($editingId === null)
        {{-- LIST --}}
        <x-admin.filter-bar :countries="$countries" :cities="$cities" :venues="$venues"
            search-model="filterSearch" country-model="filterCountry" city-model="filterCity"
            venue-model="filterVenue" date-from-model="filterDateFrom" date-to-model="filterDateTo"
            clear-action="clearFilters" class="mb-0!">
            <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="filterCategory" :aria-label="__('admin.events.category')"
                :placeholder="__('admin.filters.all_categories')"
                :options="array_merge([['value' => '', 'label' => __('admin.filters.all_categories')]], $categoryOptions)" />
            <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="filterStatus" :aria-label="__('admin.events.status')" :searchable="false"
                :placeholder="__('admin.filters.all_statuses')"
                :options="[['value' => '', 'label' => __('admin.filters.all_statuses')], ['value' => 'draft', 'label' => __('admin.events.draft')], ['value' => 'published', 'label' => __('admin.events.published')]]" />
            <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="filterFeatured" :aria-label="__('admin.filters.featured_only')" :searchable="false"
                :placeholder="__('admin.filters.all')"
                :options="[['value' => '', 'label' => __('admin.filters.all')], ['value' => '1', 'label' => __('admin.filters.featured_only')]]" />
        </x-admin.filter-bar>

        <div class="overflow-hidden rounded-xl border border-surface-variant/60">
            @if ($events->isEmpty())
                <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                    <span class="material-symbols-outlined text-[40px] text-outline">event</span>
                    <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.events.empty') }}</p>
                </div>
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
                                    @php
                                        $cancelIncomplete = in_array($ev->id, $outstandingCancellationIds, true);
                                    @endphp
                                    <td class="px-space-md py-3">
                                        @if ($ev->isCancelled() && $cancelIncomplete)
                                            <x-admin.pill tone="warn" icon="hourglass_top">{{ __('admin.events.cancel_incomplete') }}</x-admin.pill>
                                        @elseif ($ev->isCancelled())
                                            <x-admin.pill tone="error" icon="event_busy">{{ __('admin.events.cancelled') }}</x-admin.pill>
                                        @else
                                            <x-admin.pill :tone="$ev->status === 'published' ? 'success' : 'warn'">{{ __('admin.events.'.$ev->status) }}</x-admin.pill>
                                        @endif
                                    </td>
                                    <td class="px-space-md py-3 text-end">
                                        @can('manage-events')
                                        @if ($ev->isCancelled() && $cancelIncomplete)
                                            <button wire:click="confirmCancelEvent({{ $ev->id }})" title="{{ __('admin.events.cancel_rerun_help') }}" class="me-1 inline-flex items-center gap-1 rounded-lg border border-secondary-container/50 bg-secondary-fixed/40 px-3 py-1.5 text-label-md font-label-md font-bold text-on-secondary-fixed hover:bg-secondary-fixed">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">replay</span>{{ __('admin.events.cancel_rerun') }}
                                            </button>
                                        @elseif (! $ev->isCancelled())
                                            <button wire:click="confirmCancelEvent({{ $ev->id }})" class="me-1 inline-flex items-center gap-1 rounded-lg bg-error-container/60 px-3 py-1.5 text-label-md font-label-md font-bold text-on-error-container hover:bg-error-container">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">event_busy</span>{{ __('admin.events.cancel_event') }}
                                            </button>
                                        @endif
                                        @endcan
                                        @can('manage-events')
                                        <button wire:click="edit({{ $ev->id }})" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-3 py-1.5 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>{{ __('admin.events.edit') }}
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($events->hasPages())
            <div class="mt-space-md">{{ $events->links() }}</div>
        @endif
    @else
        {{-- FORM --}}
        <div class="flex flex-col gap-space-md rounded-xl border border-surface-variant/60 p-space-md">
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
                    <label id="ev-f-category" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.category') }}</label>
                    <x-form.searchable-select wire:model="category_parent_id" aria-labelledby="ev-f-category" icon="category" :options="$parentCategoryOptions" :clears="['event_category_id']" :placeholder="__('admin.events.category')" :error="$errors->has('category_parent_id')" />
                    @error('category_parent_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label id="ev-f-subcategory" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.subcategory') }}</label>
                    <x-form.searchable-select wire:model="event_category_id" aria-labelledby="ev-f-subcategory" icon="subdirectory_arrow_right" :options="$subcategoryOptions" parent-model="category_parent_id" :placeholder="__('admin.events.subcategory')" :error="$errors->has('event_category_id')" />
                    @error('event_category_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label id="ev-f-country" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.country') }}</label>
                    <x-form.searchable-select wire:model="country_id" aria-labelledby="ev-f-country" icon="public" :options="$countries" :clears="['city_id', 'venue_id']" :placeholder="__('admin.events.select_country')" />
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label id="ev-f-city" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.city') }}</label>
                    <x-form.searchable-select wire:model="city_id" aria-labelledby="ev-f-city" icon="location_city" :options="$cities" parent-model="country_id" :clears="['venue_id']" :placeholder="__('admin.events.select_city')" />
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label id="ev-f-venue" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.venue') }}</label>
                    <x-form.searchable-select wire:model="venue_id" aria-labelledby="ev-f-venue" icon="stadium" :options="$venues" parent-model="city_id" :placeholder="__('admin.events.select_venue')" :error="$errors->has('venue_id')" />
                    @if ($venueLocked)
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.events.venue_locked_note') }}</p>
                    @endif
                    @error('venue_id') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.starts_at') }}</label>
                    <input wire:model="starts_at" type="datetime-local" class="h-11 rounded-xl bg-surface-container-low px-3 text-body-md font-body-md text-on-surface focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary-container focus:outline-none @error('starts_at') ring-2 ring-error @enderror">
                    @error('starts_at') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-space-xs">
                    <label id="ev-f-layout" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.layout') }}</label>
                    <div class="flex items-center gap-space-sm">
                        <div class="min-w-0 flex-1">
                            <x-form.searchable-select height="h-11" wire:model.live="layout_key" aria-labelledby="ev-f-layout" :error="$errors->has('layout_key')"
                                :placeholder="__('admin.events.layout_none')"
                                :options="array_merge([['value' => '', 'label' => __('admin.events.layout_none')]], collect(\App\Support\SeatMap\TemplateRegistry::all())->map(fn ($t, $key) => ['value' => $key, 'label' => __($t->nameKey)])->values()->all())" />
                        </div>
                        @if ($editingId && $layout_key)
                            @can('manage-events')
                            <button type="button" wire:click="applyLayout" wire:loading.attr="disabled" wire:target="applyLayout" class="inline-flex h-11 shrink-0 items-center gap-1 rounded-xl bg-primary-container px-space-md text-label-md font-label-md font-bold text-on-primary hover:bg-primary disabled:opacity-60">
                                <span class="material-symbols-outlined text-[18px]">dashboard_customize</span>{{ __('admin.events.apply_layout') }}
                            </button>
                            @endcan
                        @endif
                    </div>
                    @error('layout_key') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end gap-space-md">
                    <div class="flex flex-1 flex-col gap-space-xs">
                        <label id="ev-f-status" class="text-label-md font-label-md font-semibold text-on-surface">{{ __('admin.events.status') }}</label>
                        <x-form.searchable-select height="h-11" wire:model="status" aria-labelledby="ev-f-status" :searchable="false"
                            :options="[['value' => 'draft', 'label' => __('admin.events.draft')], ['value' => 'published', 'label' => __('admin.events.published')]]" />
                    </div>
                    <label class="flex h-11 cursor-pointer items-center gap-2 rounded-xl bg-surface-container-low px-3">
                        <x-form.checkbox wire:model="is_featured" />
                        <span class="text-body-md font-body-md text-on-surface">{{ __('admin.events.featured') }}</span>
                    </label>
                </div>
            </div>
            @can('manage-events')
            <div class="flex items-center gap-space-sm">
                <button wire:click="save" class="inline-flex items-center gap-1 rounded-xl bg-orange-brand-cta px-space-lg py-2.5 text-title-md font-title-md font-bold text-on-secondary hover:bg-secondary">
                    <span class="material-symbols-outlined text-[20px]">save</span>{{ __('admin.events.save') }}
                </button>
            </div>
            @endcan
        </div>

        {{-- SECTORS (existing event only) --}}
        @if ($event)
            <div class="flex flex-col gap-space-md rounded-xl border border-surface-variant/60 p-space-md">
                <div class="flex flex-col gap-0.5">
                    <h3 class="text-title-md font-title-md font-bold text-primary-container">{{ __('admin.events.sectors') }}</h3>
                    <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.events.sectors_hint') }}</p>
                </div>

                @php
                    $slotCodes = $layout_key ? \App\Support\SeatMap\TemplateRegistry::slotCodes($layout_key) : [];
                @endphp
                <div class="grid grid-cols-1 gap-space-md lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:items-start">
                {{-- Place map: reflects the event's current sectors (colours + codes) --}}
                <aside class="order-first flex flex-col gap-space-xs lg:order-last lg:sticky lg:top-space-md" aria-label="{{ __('admin.events.map_title') }}">
                    <div class="flex flex-col gap-0.5">
                        <h4 class="flex items-center gap-1.5 text-label-md font-label-md font-bold text-primary-container">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">map</span>{{ __('admin.events.map_title') }}
                        </h4>
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.events.map_hint') }}</p>
                    </div>
                    @php
                        $mapKind = $seatMap['kind'] ?? null;
                    @endphp
                    <div class="rounded-2xl bg-primary-container p-space-sm shadow-ambient sm:p-space-md">
                        @if (in_array($mapKind, ['template', 'custom_svg'], true))
                            <div class="[&_svg]:h-auto [&_svg]:w-full">
                                @if ($mapKind === 'template')
                                    <svg viewBox="0 0 400 300" class="w-full select-none" role="img" aria-label="{{ __('admin.events.map_title') }}">
                                        @include('components.seatmap.templates.'.$seatMap['key'], ['sectors' => $sectorByCode, 'selected' => null])
                                    </svg>
                                @else
                                    {!! $seatMap['svg'] !!}
                                @endif
                            </div>
                        @elseif ($event->sectors->isEmpty())
                            <div class="flex flex-col items-center gap-1 px-space-sm py-space-lg text-center text-on-primary/80">
                                <span class="material-symbols-outlined text-[36px]" aria-hidden="true">grid_off</span>
                                <p class="text-label-md font-label-md">{{ __('admin.events.map_empty') }}</p>
                            </div>
                        @else
                            @php
                                $mapSectors = $event->sectors->sortBy('sort_order')->values();
                                $half = (int) ceil($mapSectors->count() / 2);
                                $topTier = $mapSectors->take($half);
                                $bottomTier = $mapSectors->slice($half)->values();
                            @endphp
                            <svg viewBox="0 0 400 300" class="w-full select-none" role="img" aria-label="{{ __('admin.events.map_title') }}">
                                <ellipse cx="200" cy="150" rx="58" ry="42" fill="#f3eaff" stroke="#cbc4cf" stroke-width="2"></ellipse>
                                <text x="200" y="155" text-anchor="middle" fill="#49454e" font-size="12" font-weight="600">{{ __('event.pitch') }}</text>
                                @if ($mapSectors->whereNotNull('shape')->isNotEmpty())
                                    @foreach ($mapSectors as $ms)
                                        @continue(! $ms->shape)
                                        <g>
                                            <polygon points="{{ $ms->shape['points'] }}" fill="{{ $ms->color }}" stroke="#ffffff" stroke-width="1.5"></polygon>
                                            <text x="{{ $ms->shape['lx'] }}" y="{{ $ms->shape['ly'] + 5 }}" text-anchor="middle" fill="#ffffff" font-size="15" font-weight="700">{{ $ms->code }}</text>
                                        </g>
                                    @endforeach
                                @else
                                    @foreach ($topTier as $i => $ms)
                                        @php $w = 360 / max($topTier->count(), 1); @endphp
                                        <g>
                                            <rect x="{{ 23 + $i * $w }}" y="30" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $ms->color }}"></rect>
                                            <text x="{{ 20 + $i * $w + $w / 2 }}" y="65" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $ms->code }}</text>
                                        </g>
                                    @endforeach
                                    @foreach ($bottomTier as $i => $ms)
                                        @php $w = 360 / max($bottomTier->count(), 1); @endphp
                                        <g>
                                            <rect x="{{ 23 + $i * $w }}" y="210" width="{{ $w - 6 }}" height="60" rx="8" fill="{{ $ms->color }}"></rect>
                                            <text x="{{ 20 + $i * $w + $w / 2 }}" y="245" text-anchor="middle" fill="#ffffff" font-size="16" font-weight="700">{{ $ms->code }}</text>
                                        </g>
                                    @endforeach
                                @endif
                            </svg>
                        @endif
                    </div>
                    @if ($mapKind !== 'template' && $mapKind !== 'custom_svg')
                        <p class="flex items-start gap-1.5 text-label-sm font-label-sm text-on-surface-variant">
                            <span class="material-symbols-outlined text-[16px] text-orange-brand-text" aria-hidden="true">info</span>{{ __('admin.events.map_no_shape') }}
                        </p>
                    @endif
                </aside>

                <div class="flex min-w-0 flex-col gap-space-md">
                <div class="flex flex-col gap-space-xs">
                    @foreach ($event->sectors->sortBy('sort_order') as $s)
                        <div wire:key="sector-{{ $s->id }}" class="flex flex-col gap-space-sm rounded-xl bg-surface-container-low p-space-sm">
                            <div class="flex flex-wrap items-center gap-space-sm">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-outline-variant bg-surface-container-lowest px-2.5 py-0.5 text-label-sm font-label-sm font-bold text-on-surface"><span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $s->color }}" aria-hidden="true"></span>{{ $s->code }}</span>
                                <span class="min-w-0 flex-1 text-body-md font-body-md text-on-surface">{{ $s->name }}</span>
                                @if ($layout_key && ! in_array($s->code, $slotCodes, true))
                                    <x-admin.pill tone="warn">{{ __('admin.events.sector_extra') }}</x-admin.pill>
                                @endif
                                <span class="text-label-md font-label-md text-on-surface-variant">{{ $s->basePrice()?->format($locale) }} · {{ $s->capacity }}</span>
                                @if ($editingSectorId !== $s->id)
                                    @can('manage-events')
                                    <button type="button" wire:click="startEditSector({{ $s->id }})" class="inline-flex items-center gap-1 rounded-lg bg-surface-container-high px-2.5 py-1 text-label-md font-label-md font-bold text-primary hover:bg-surface-container-highest" title="{{ __('admin.events.edit_sector') }}" aria-label="{{ __('admin.events.edit_sector') }}">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    @endcan
                                @endif
                                @can('manage-events')
                                <button type="button" wire:click="deleteSector({{ $s->id }})" class="text-error hover:underline" aria-label="{{ __('admin.events.delete') }}"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                                @endcan
                            </div>

                            @if ($editingSectorId === $s->id)
                                <div class="flex flex-col gap-space-sm rounded-xl border border-dashed border-outline-variant bg-surface-container-lowest p-space-sm">
                                    <div class="grid grid-cols-1 gap-space-sm sm:grid-cols-2 xl:grid-cols-3">
                                        <label class="flex flex-col gap-space-xs">
                                            <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('admin.events.sector_name_ar') }}</span>
                                            <input wire:model="editSector.name_ar" dir="rtl" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                                        </label>
                                        <label class="flex flex-col gap-space-xs">
                                            <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('admin.events.sector_name_en') }}</span>
                                            <input wire:model="editSector.name_en" dir="ltr" class="h-10 rounded-lg bg-surface-container-low px-2 text-start text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                                        </label>
                                        <label class="flex flex-col gap-space-xs">
                                            <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('admin.events.color') }}</span>
                                            <input wire:model="editSector.color" type="color" class="h-10 w-full rounded-lg bg-surface-container-low">
                                        </label>
                                        <label class="flex flex-col gap-space-xs">
                                            <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('admin.events.base_price') }}</span>
                                            <input wire:model="editSector.base_price" type="number" step="0.01" min="0" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                                        </label>
                                        <label class="flex flex-col gap-space-xs">
                                            <span class="text-label-sm font-label-sm font-semibold text-on-surface-variant">{{ __('admin.events.capacity') }}</span>
                                            <input wire:model="editSector.capacity" type="number" min="1" class="h-10 rounded-lg bg-surface-container-low px-2 text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container">
                                        </label>
                                    </div>
                                    @error('editSector.*') <p class="text-label-sm font-label-sm text-error">{{ $message }}</p> @enderror
                                    <div class="flex items-center gap-space-sm">
                                        <button type="button" wire:click="saveSector({{ $s->id }})" class="inline-flex h-10 items-center gap-1 rounded-lg bg-orange-brand-cta px-space-md text-label-md font-label-md font-bold text-on-secondary hover:bg-secondary">
                                            <span class="material-symbols-outlined text-[18px]">save</span>{{ __('admin.events.save_sector') }}
                                        </button>
                                        <button type="button" wire:click="cancelEditSector" class="inline-flex h-10 items-center rounded-lg bg-surface-container px-space-md text-label-md font-label-md font-bold text-primary hover:bg-surface-container-high">
                                            {{ __('admin.events.cancel') }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- add sector --}}
                @can('manage-events')
                <div class="grid grid-cols-2 gap-space-sm rounded-xl border border-dashed border-outline-variant p-space-md sm:grid-cols-3">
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
                @endcan
                </div>
                </div>
            </div>
        @endif
    @endif
    </div>
    </x-admin.panel>

    {{-- Cancel-event confirmation modal --}}
    @if ($cancellingEventId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-primary/50 p-margin-mobile" wire:key="cancel-event-modal"
             role="dialog" aria-modal="true" aria-labelledby="cancel-event-title" aria-describedby="cancel-event-body"
             x-data x-on:keydown.escape.window="$wire.dismissCancelEvent()">
            <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-space-lg shadow-ambient-lg">
                <div class="mb-space-sm flex items-center gap-space-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-error-container text-on-error-container" aria-hidden="true">
                        <span class="material-symbols-outlined text-[22px]">event_busy</span>
                    </span>
                    <h3 id="cancel-event-title" class="text-title-md font-title-md font-bold text-on-surface">{{ __('admin.events.cancel_title') }}</h3>
                </div>
                <p id="cancel-event-body" class="sr-only">{{ __('admin.events.cancel_body') }}</p>
                <div class="rounded-xl bg-surface-container-low p-space-sm">
                    <p class="mb-space-xs text-label-md font-label-md font-bold text-on-surface">{{ __('admin.events.cancel_effects_title') }}</p>
                    <ul class="flex flex-col gap-1.5 text-label-md font-label-md text-on-surface-variant">
                        @foreach (['refund' => 'payments', 'unpaid' => 'receipt_long', 'listings' => 'inventory_2', 'close' => 'storefront'] as $k => $ic)
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined mt-px text-[18px] text-on-surface-variant" aria-hidden="true">{{ $ic }}</span>{{ __('admin.events.cancel_effect_'.$k) }}
                            </li>
                        @endforeach
                        <li class="flex items-start gap-2 font-semibold text-on-secondary-fixed">
                            <span class="material-symbols-outlined mt-px text-[18px] text-orange-brand-text" aria-hidden="true">warning</span>{{ __('admin.events.cancel_effect_manual') }}
                        </li>
                    </ul>
                </div>
                <div class="mt-space-md flex flex-col-reverse gap-space-sm sm:flex-row sm:items-center sm:justify-end">
                    <button wire:click="dismissCancelEvent" x-init="$el.focus()" class="rounded-xl bg-surface-container px-space-md py-2 text-label-md font-label-md font-bold text-on-surface hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary-container">{{ __('admin.events.cancel_keep') }}</button>
                    <button wire:click="cancelEvent" wire:loading.attr="disabled" class="inline-flex items-center justify-center gap-1 rounded-xl bg-error px-space-md py-2 text-label-md font-label-md font-bold text-on-error hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-error/50 disabled:opacity-60">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">event_busy</span>{{ __('admin.events.cancel_confirm') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

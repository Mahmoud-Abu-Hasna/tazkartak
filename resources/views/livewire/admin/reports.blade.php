@php
    $tabIcons = ['sales' => 'payments', 'escrow' => 'lock_clock', 'listings' => 'fact_check', 'users' => 'group'];
@endphp
<div class="flex flex-col gap-space-md">
    <x-admin.panel :title="__('admin.reports.title')" :subtitle="__('admin.reports.subtitle')" icon="assessment">
        <x-slot:actions>
            @if ($canExport)
                <button type="button" wire:click="export" data-testid="reports-export"
                        class="inline-flex items-center gap-1 rounded-xl bg-primary-container px-space-md py-2.5 text-title-md font-title-md text-on-primary hover:bg-primary">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>{{ __('admin.reports.export') }}
                </button>
            @endif
        </x-slot:actions>

        <div class="flex flex-col gap-space-md">
            @if (session('admin_status'))
                <div class="flex items-start gap-2 rounded-xl border border-on-tertiary-container/30 bg-tertiary-fixed/30 px-space-md py-space-sm text-label-md font-label-md leading-relaxed text-on-tertiary-fixed-variant" role="status">
                    <span class="material-symbols-outlined shrink-0 text-[18px]" aria-hidden="true">check_circle</span><span class="min-w-0">{{ session('admin_status') }}</span>
                </div>
            @endif

            {{-- Tabs --}}
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="{{ __('admin.reports.title') }}">
                @foreach ($tabs as $t)
                    <button type="button" role="tab" wire:click="setTab('{{ $t }}')" aria-selected="{{ $tab === $t ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-1 rounded-xl px-space-md py-2 text-label-md font-label-md font-bold focus:outline-none focus:ring-2 focus:ring-primary-container {{ $tab === $t ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high' }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $tabIcons[$t] }}</span>{{ __('admin.reports.tab_'.$t) }}
                    </button>
                @endforeach
            </div>

            <x-admin.filter-bar :countries="$countries" :cities="$cities" :venues="$venues" :show-venue="$tab !== 'users'" class="mb-0!">
                @if ($tab === 'sales')
                    <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="statusFilter" :aria-label="__('admin.filters.all_statuses')" :searchable="false"
                        :placeholder="__('admin.filters.all_statuses')"
                        :options="array_merge([['value' => '', 'label' => __('admin.filters.all_statuses')]], array_map(fn ($s) => ['value' => $s, 'label' => __('dashboard.status.'.$s)], $orderStatuses))" />
                @elseif ($tab === 'escrow')
                    <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="typeFilter" :aria-label="__('admin.reports.all_types')" :searchable="false"
                        :placeholder="__('admin.reports.all_types')"
                        :options="array_merge([['value' => '', 'label' => __('admin.reports.all_types')]], array_map(fn ($s) => ['value' => $s, 'label' => __('admin.reports.type_'.$s)], $txTypes))" />
                    <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="statusFilter" :aria-label="__('admin.filters.all_statuses')" :searchable="false"
                        :placeholder="__('admin.filters.all_statuses')"
                        :options="array_merge([['value' => '', 'label' => __('admin.filters.all_statuses')]], array_map(fn ($s) => ['value' => $s, 'label' => __('admin.reports.tx_status_'.$s)], $txStatuses))" />
                @elseif ($tab === 'listings')
                    <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="statusFilter" :aria-label="__('admin.filters.all_statuses')" :searchable="false"
                        :placeholder="__('admin.filters.all_statuses')"
                        :options="array_merge([['value' => '', 'label' => __('admin.filters.all_statuses')]], array_map(fn ($s) => ['value' => $s, 'label' => __('dashboard.status.'.$s)], $listingStatuses))" />
                @else
                    <x-form.searchable-select height="h-11" wrapper-class="min-w-44" wire:model.live="typeFilter" :aria-label="__('admin.users.all_roles')" :searchable="false"
                        :placeholder="__('admin.users.all_roles')"
                        :options="array_merge([['value' => '', 'label' => __('admin.users.all_roles')]], array_map(fn ($r) => ['value' => $r, 'label' => __('admin.users.role_'.$r)], $userRoles))" />
                @endif
            </x-admin.filter-bar>

            @php
                $th = 'px-space-md py-space-sm text-start text-label-sm font-label-sm font-bold text-on-surface-variant whitespace-nowrap';
                $td = 'px-space-md py-space-sm text-body-md font-body-md text-on-surface whitespace-nowrap';
                $num = 'text-end tabular-nums';
                $listingPill = ['pending_review' => 'warn', 'accepted' => 'info', 'sold' => 'success', 'rejected' => 'error', 'withdrawn' => 'neutral'];
                $pill = ['paid' => 'info', 'attended' => 'warn', 'released' => 'success', 'disputed' => 'error', 'refunded' => 'error'];
            @endphp

            {{-- Preview region --}}
            <div class="overflow-hidden rounded-xl border border-surface-variant/60" role="tabpanel" data-tab="{{ $tab }}">
                @if ($preview[$tab]->isEmpty())
                    <div class="flex flex-col items-center gap-space-sm p-space-xl text-center">
                        <span class="material-symbols-outlined text-[40px] text-outline" aria-hidden="true">{{ $tabIcons[$tab] }}</span>
                        <p class="text-body-md font-body-md text-on-surface-variant">{{ __('admin.reports.empty') }}</p>
                    </div>
                @elseif ($tab === 'sales')
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-max" data-testid="sales-table">
                            <thead class="bg-surface-container">
                                <tr>
                                    @foreach (['order', 'date', 'country', 'status', 'buyer'] as $c)<th class="{{ $th }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                    @foreach (['subtotal', 'discount', 'vat', 'service_fee', 'total'] as $c)<th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-variant/60">
                                @foreach ($rows as $o)
                                    <tr>
                                        <td class="{{ $td }} font-mono" dir="ltr">{{ $o->order_number }}</td>
                                        <td class="{{ $td }}">{{ $o->created_at?->toDateString() }}</td>
                                        <td class="{{ $td }}">{{ $o->country?->name }}</td>
                                        <td class="{{ $td }}"><x-admin.pill :tone="$pill[$o->status] ?? 'neutral'">{{ __('dashboard.status.'.$o->status) }}</x-admin.pill></td>
                                        <td class="{{ $td }}">{{ $o->buyer?->name }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $o->subtotal()->format() }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $o->discount()->format() }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $o->vat()->format() }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $o->serviceFee()->format() }}</td>
                                        <td class="{{ $td }} {{ $num }} font-bold">{{ $o->total()->format() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($tab === 'listings')
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-max" data-testid="listings-table">
                            <thead class="bg-surface-container">
                                <tr>
                                    @foreach (['listing', 'event', 'sector', 'seller', 'status'] as $c)<th class="{{ $th }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                    <th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_quantity') }}</th>
                                    <th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_price') }}</th>
                                    @foreach (['review', 'reviewer', 'reviewed_at'] as $c)<th class="{{ $th }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-variant/60">
                                @foreach ($rows as $l)
                                    <tr>
                                        <td class="{{ $td }} font-mono" dir="ltr">#{{ $l->id }}</td>
                                        <td class="{{ $td }}">{{ $l->event?->title }}</td>
                                        <td class="{{ $td }} font-mono" dir="ltr">{{ $l->sector?->code }}</td>
                                        <td class="{{ $td }}">{{ $l->seller?->name }}</td>
                                        <td class="{{ $td }}"><x-admin.pill :tone="$listingPill[$l->status] ?? 'neutral'">{{ __('dashboard.status.'.$l->status) }}</x-admin.pill></td>
                                        <td class="{{ $td }} {{ $num }}">{{ $l->quantity }}</td>
                                        <td class="{{ $td }} {{ $num }} font-bold">{{ $l->price()->format() }}</td>
                                        <td class="{{ $td }}">{{ \App\Services\Reports\ReportQuery::reviewLabel($l) }}</td>
                                        <td class="{{ $td }}">{{ $l->reviewer?->name }}</td>
                                        <td class="{{ $td }}">{{ $l->reviewed_at?->toDateString() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($tab === 'users')
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-max" data-testid="users-table">
                            <thead class="bg-surface-container">
                                <tr>
                                    @foreach (['name', 'email', 'roles', 'registered'] as $c)<th class="{{ $th }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                    @foreach (['listings', 'sold'] as $c)<th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                    <th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_volume') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-variant/60">
                                @foreach ($rows as $u)
                                    <tr data-user-id="{{ $u->id }}">
                                        <td class="{{ $td }}">{{ $u->name }}</td>
                                        <td class="{{ $td }}" dir="ltr">{{ $u->email }}</td>
                                        <td class="{{ $td }}">{{ \App\Services\Reports\ReportQuery::rolesLabel($u) }}</td>
                                        <td class="{{ $td }}">{{ $u->created_at?->toDateString() }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $u->listings_count }}</td>
                                        <td class="{{ $td }} {{ $num }}">{{ $u->sold_listings_count }}</td>
                                        <td class="{{ $td }} {{ $num }} font-bold">
                                            {{-- One line per currency; currencies are never summed together. --}}
                                            @forelse ($volumes[$u->id] ?? [] as $cur => $minor)
                                                <div data-volume-currency="{{ $cur }}">{{ \App\Support\Money::of($minor, $cur)->format() }}</div>
                                            @empty
                                                <span class="font-normal text-on-surface-variant">&mdash;</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-max" data-testid="escrow-table">
                            <thead class="bg-surface-container">
                                <tr>
                                    @foreach (['date', 'type', 'status', 'order', 'user'] as $c)<th class="{{ $th }}">{{ __('admin.reports.col_'.$c) }}</th>@endforeach
                                    <th class="{{ $th }} {{ $num }}">{{ __('admin.reports.col_amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-variant/60">
                                @foreach ($rows as $t)
                                    @php $dbl = \App\Services\Reports\ReportQuery::isDoubleUse($t); @endphp
                                    <tr class="{{ $dbl ? 'bg-error-container/30' : '' }}" @if ($dbl) data-double-use="1" @endif>
                                        <td class="{{ $td }}">{{ $t->created_at?->toDateString() }}</td>
                                        <td class="{{ $td }}">
                                            <x-admin.pill :tone="$dbl || $t->type === 'penalty' ? 'error' : 'neutral'" :icon="$dbl ? 'gavel' : null">{{ \App\Services\Reports\ReportQuery::typeLabel($t) }}</x-admin.pill>
                                        </td>
                                        <td class="{{ $td }}">{{ __('admin.reports.tx_status_'.$t->status) }}</td>
                                        <td class="{{ $td }} font-mono" dir="ltr">{{ $t->order?->order_number }}</td>
                                        <td class="{{ $td }}">{{ $t->user?->name }}</td>
                                        <td class="{{ $td }} {{ $num }} font-bold">{{ $t->amount()->format() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($preview[$tab]->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-space-sm">
                    <p class="text-label-md font-label-md text-on-surface-variant">{{ __('admin.reports.showing', ['from' => $preview[$tab]->firstItem(), 'to' => $preview[$tab]->lastItem(), 'total' => $preview[$tab]->total()]) }}</p>
                    @if ($preview[$tab]->hasPages())
                        <div>{{ $preview[$tab]->links() }}</div>
                    @endif
                </div>

                {{-- Per-currency totals: currencies are never combined. --}}
                <div class="grid gap-space-md md:grid-cols-2" data-testid="report-totals">
                    @if ($tab === 'sales')
                        @foreach ($salesTotals as $cur => $t)
                            <section class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" data-currency="{{ $cur }}">
                                <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.reports.totals_currency', ['currency' => $cur]) }}</h3>
                                <p class="mb-space-sm text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.reports.totals_net') }}</p>
                                <dl class="grid grid-cols-2 gap-x-space-md gap-y-1 text-body-md font-body-md">
                                    <dt class="text-on-surface-variant">{{ __('admin.reports.orders_count') }}</dt><dd class="text-end tabular-nums">{{ $t['count'] }}</dd>
                                    @foreach (['subtotal', 'discount', 'vat', 'service_fee', 'total'] as $c)
                                        <dt class="text-on-surface-variant">{{ __('admin.reports.col_'.$c) }}</dt><dd class="text-end tabular-nums {{ $c === 'total' ? 'font-bold' : '' }}">{{ $t[$c.'_minor']->format() }}</dd>
                                    @endforeach
                                </dl>
                            </section>
                        @endforeach
                        @if (empty($salesTotals))
                            <p class="text-label-md font-label-md text-on-surface-variant" data-testid="sales-totals-none">{{ __('admin.reports.totals_none') }}</p>
                        @endif
                    @elseif ($tab === 'listings')
                        @foreach ($listingsTotals as $cur => $t)
                            <section class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" data-currency="{{ $cur }}">
                                <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.reports.totals_currency', ['currency' => $cur]) }}</h3>
                                <dl class="grid grid-cols-2 gap-x-space-md gap-y-1 text-body-md font-body-md">
                                    <dt class="text-on-surface-variant">{{ __('admin.reports.listings_count') }}</dt><dd class="text-end tabular-nums">{{ $t['count'] }}</dd>
                                    <dt class="font-bold text-on-surface-variant">{{ __('admin.reports.col_value') }}</dt><dd class="text-end tabular-nums font-bold">{{ $t['value']->format() }}</dd>
                                    @foreach ($t['by_status'] as $status => $st)
                                        <dt class="text-on-surface-variant">{{ __('dashboard.status.'.$status) }} ({{ $st['count'] }})</dt><dd class="text-end tabular-nums">{{ $st['value']->format() }}</dd>
                                    @endforeach
                                </dl>
                            </section>
                        @endforeach
                    @elseif ($tab === 'users')
                        <section class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" data-testid="users-totals">
                            <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.reports.totals') }}</h3>
                            <dl class="grid grid-cols-2 gap-x-space-md gap-y-1 text-body-md font-body-md">
                                <dt class="text-on-surface-variant">{{ __('admin.reports.registrations_count') }}</dt><dd class="text-end tabular-nums">{{ $usersTotals['registrations'] }}</dd>
                                <dt class="text-on-surface-variant">{{ __('admin.reports.sellers_count') }}</dt><dd class="text-end tabular-nums">{{ $usersTotals['sellers'] }}</dd>
                            </dl>
                        </section>
                        @foreach ($usersTotals['volume'] as $cur => $money)
                            <section class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" data-currency="{{ $cur }}">
                                <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.reports.totals_currency', ['currency' => $cur]) }}</h3>
                                <dl class="grid grid-cols-2 gap-x-space-md gap-y-1 text-body-md font-body-md">
                                    <dt class="text-on-surface-variant">{{ __('admin.reports.col_volume') }}</dt><dd class="text-end tabular-nums font-bold">{{ $money->format() }}</dd>
                                </dl>
                            </section>
                        @endforeach
                    @else
                        @foreach ($escrowTotals as $cur => $byType)
                            <section class="rounded-xl border border-surface-variant/60 bg-surface-container-lowest p-space-md" data-currency="{{ $cur }}">
                                <h3 class="mb-space-sm text-title-md font-title-md font-bold text-on-surface">{{ __('admin.reports.totals_currency', ['currency' => $cur]) }}</h3>
                                <dl class="grid grid-cols-2 gap-x-space-md gap-y-1 text-body-md font-body-md">
                                    @foreach ($byType as $type => $t)
                                        <dt class="text-on-surface-variant">{{ __('admin.reports.type_'.$type) }} ({{ $t['count'] }})</dt><dd class="text-end tabular-nums">{{ $t['amount']->format() }}</dd>
                                    @endforeach
                                </dl>
                            </section>
                        @endforeach
                    @endif
                </div>
            @endif
        </div>
    </x-admin.panel>
</div>

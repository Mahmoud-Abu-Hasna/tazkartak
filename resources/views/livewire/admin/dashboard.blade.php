@php
    use Illuminate\Support\Carbon;

    $cur = $primaryCurrency;                       // string|null
    $multi = count($currencies) > 1;
    $fmt = fn (string $stat) => $cur && isset($money[$stat][$cur]) ? $money[$stat][$cur]->format() : '—';

    $series = $cur ? ($revenueSeries[$cur] ?? []) : [];
    $revPoints = array_map(fn ($p) => $p['money']->minor, $series);
    $hasRevenue = count(array_filter($revPoints)) > 0;
    $revTotalFmt = ($cur && $hasRevenue) ? \App\Support\Money::of(array_sum($revPoints), $cur)->format() : null;
    $rangeStart = $series ? Carbon::parse($series[0]['date'])->translatedFormat('j M') : null;
    $rangeEnd = $series ? Carbon::parse($series[array_key_last($series)]['date'])->translatedFormat('j M') : null;

    $signupValues = array_column($signupSeries, 'count');
    $signupLabels = array_map(fn ($p) => Carbon::parse($p['date'])->format('j'), $signupSeries);
    $signupTotal = array_sum($signupValues);

    $funnelTotal = $funnel['paid'] + $funnel['attended'] + $funnel['released'] + $funnel['disputed'];
    $funnelRows = [
        ['funnel_paid', $funnel['paid'], 'primary-container', 'bg-primary-container'],
        ['funnel_attended', $funnel['attended'], 'tertiary', 'bg-on-tertiary-container'],
        ['funnel_released', $funnel['released'], 'secondary-container', 'bg-secondary-container'],
        ['funnel_disputed', $funnel['disputed'], 'error', 'bg-error'],
    ];

    // Releasable escrow: list each currency that has a non-zero releasable balance.
    $releasable = collect($money['escrow_releasable'] ?? [])->filter(fn ($m) => ! $m->isZero());
    $refundsOutstanding = collect($money['refunds_outstanding'] ?? [])->filter(fn ($m) => ! $m->isZero());
    $releasableLabel = $releasable->map(fn ($m) => $m->format())->implode(' · ');

    $attention = array_values(array_filter([
        $listings['pending_review'] > 0 ? [
            'icon' => 'fact_check', 'label' => 'attention_listings', 'value' => (string) $listings['pending_review'],
            'tone' => 'warn', 'pill' => 'attention_pending', 'route' => 'admin.listings',
        ] : null,
        $openDisputes > 0 ? [
            'icon' => 'gavel', 'label' => 'attention_disputes', 'value' => (string) $openDisputes,
            'tone' => 'error', 'pill' => 'attention_urgent', 'route' => 'admin.disputes',
        ] : null,
        $releasable->isNotEmpty() ? [
            'icon' => 'account_balance_wallet', 'label' => 'attention_releasable', 'value' => $releasableLabel,
            'tone' => 'success', 'pill' => 'attention_ready', 'route' => 'admin.orders',
        ] : null,
        ($pendingManualPayments ?? 0) > 0 ? [
            'icon' => 'price_check', 'label' => 'attention_manual', 'value' => (string) $pendingManualPayments,
            'tone' => 'warn', 'pill' => 'attention_pending', 'route' => 'admin.manual-payments',
        ] : null,
        $refundsOutstanding->isNotEmpty() ? [
            'icon' => 'currency_exchange', 'label' => 'attention_refunds', 'value' => $refundsOutstanding->map(fn ($m) => $m->format())->implode(' · '),
            'tone' => 'error', 'pill' => 'attention_urgent', 'route' => 'admin.refunds',
        ] : null,
    ]));

    $kpis = [
        ['payments', 'kpi_gmv', 'gmv', 'bg-primary-container/10 text-primary-container', null],
        ['account_balance', 'kpi_gross', 'gross', 'bg-secondary-fixed text-on-secondary-fixed', 'kpi_gross_hint'],
        ['lock_clock', 'kpi_escrow', 'escrow_held', 'bg-tertiary-fixed/30 text-on-tertiary-fixed-variant', null],
        ['receipt_long', 'kpi_fees', 'fees', 'bg-surface-container-high text-on-surface-variant', 'kpi_fees_hint'],
    ];
@endphp

<div class="flex flex-col gap-space-lg">
    {{-- Header --}}
    <div class="flex flex-wrap items-end justify-between gap-space-sm">
        <div>
            <h1 class="text-headline-md font-headline-md font-bold text-on-surface">{{ __('admin.dashboard.title') }}</h1>
            <p class="text-body-md text-on-surface-variant">{{ __('admin.dashboard.subtitle') }}</p>
        </div>
        @if ($cur)
            <x-admin.pill tone="info" icon="payments"><span dir="ltr">{{ $cur }}</span></x-admin.pill>
        @endif
    </div>

    {{-- 1. KPI row --}}
    <div class="grid grid-cols-1 gap-space-md sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as [$icon, $label, $stat, $accent, $hint])
            @php
                $d = $cur ? ($deltas[$stat][$cur] ?? null) : null; // flow stats only; escrow_held has none
                $deltaText = $d ? ($d['new'] ? __('admin.dashboard.delta_new') : ($d['pct'] > 0 ? '+' : '').$d['pct'].'%') : null;
            @endphp
            <x-admin.stat-card :icon="$icon" :label="__('admin.dashboard.'.$label)" :value="$fmt($stat)" :accent="$accent"
                :delta="$deltaText" :delta-dir="$d['dir'] ?? 'up'">
                @if ($hint || $d)
                    <x-slot:chart>
                        @if ($stat === 'gross' && $hasRevenue)
                            <x-chart.sparkline :points="$revPoints" tone="secondary-container" />
                        @endif
                        @if ($d)
                            <p class="mt-space-xs text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.dashboard.delta_basis') }}</p>
                        @endif
                        @if ($hint)
                            <p class="mt-space-xs text-label-md font-label-md text-on-surface-variant">{{ __('admin.dashboard.'.$hint) }}</p>
                        @endif
                    </x-slot:chart>
                @endif
            </x-admin.stat-card>
        @endforeach
    </div>

    {{-- 2. Charts band --}}
    <div class="grid grid-cols-1 gap-space-md lg:grid-cols-3">
        <x-admin.panel icon="show_chart" :title="__('admin.dashboard.revenue_title')" :subtitle="__('admin.dashboard.revenue_sub')">
            <x-chart.sparkline :points="$revPoints" tone="secondary-container" height="h-32" />
            @if ($revTotalFmt)
                <p class="sr-only">{{ __('admin.dashboard.revenue_total', ['amount' => $revTotalFmt]) }}</p>
            @endif
            <div class="mt-space-xs flex justify-between text-label-md font-label-md text-on-surface-variant">
                <span>{{ $rangeStart }}</span>
                <span>{{ $rangeEnd }}</span>
            </div>
            @unless ($hasRevenue)
                <p class="mt-space-sm text-body-md text-on-surface-variant">{{ __('admin.dashboard.revenue_empty') }}</p>
            @endunless
        </x-admin.panel>

        <x-admin.panel icon="person_add" :title="__('admin.dashboard.signups_title')" :subtitle="__('admin.dashboard.signups_sub')">
            <x-chart.bars :values="$signupValues" :labels="$signupLabels" tone="primary-container" height="h-28" />
            <p class="mt-space-sm text-body-md font-bold text-on-surface">{{ __('admin.dashboard.signups_total', ['count' => $signupTotal]) }}</p>
        </x-admin.panel>

        <x-admin.panel icon="filter_alt" :title="__('admin.dashboard.funnel_title')" :subtitle="__('admin.dashboard.funnel_sub')">
            @if ($funnelTotal > 0)
                <div class="flex flex-wrap items-center gap-space-md">
                    <x-chart.donut :segments="array_map(fn ($r) => ['value' => $r[1], 'tone' => $r[2]], $funnelRows)" size="h-32 w-32">
                        <p class="text-headline-sm font-headline-sm font-bold text-on-surface">{{ $funnelTotal }}</p>
                        <p class="text-label-sm font-label-sm text-on-surface-variant">{{ __('admin.dashboard.orders_in_funnel') }}</p>
                    </x-chart.donut>
                    <ul class="flex min-w-0 flex-1 flex-col gap-space-xs">
                        @foreach ($funnelRows as [$key, $count, , $dot])
                            <li class="flex items-center justify-between gap-space-sm text-body-md">
                                <span class="flex items-center gap-space-xs text-on-surface-variant">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ __('admin.dashboard.'.$key) }}
                                </span>
                                <span class="font-bold text-on-surface">{{ $count }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="flex flex-col items-center gap-space-xs py-space-md text-center text-on-surface-variant">
                    <span class="material-symbols-outlined text-[32px]" aria-hidden="true">filter_alt</span>
                    <p class="text-body-md">{{ __('admin.dashboard.funnel_empty') }}</p>
                </div>
            @endif
        </x-admin.panel>
    </div>

    {{-- 3. Needs attention + multi-currency breakdown --}}
    <div class="grid grid-cols-1 gap-space-md lg:grid-cols-3">
        <x-admin.panel icon="notifications_active" :title="__('admin.dashboard.attention_title')" :subtitle="__('admin.dashboard.attention_sub')" class="lg:col-span-2">
            @if (count($attention))
                <ul class="flex flex-col divide-y divide-surface-variant/60">
                    @foreach ($attention as $row)
                        <li>
                            <a href="{{ route($row['route']) }}" wire:navigate
                               class="group -mx-space-sm flex items-center gap-space-md rounded-xl px-space-sm py-space-sm transition-colors hover:bg-surface-container-low focus-visible:outline-2 focus-visible:outline-primary-container">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container text-primary-container">
                                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $row['icon'] }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-title-md font-title-md text-on-surface">{{ __('admin.dashboard.'.$row['label']) }}</span>
                                    <span class="block truncate text-body-md font-bold text-on-surface-variant">{{ $row['value'] }}</span>
                                </span>
                                <x-admin.pill :tone="$row['tone']">{{ __('admin.dashboard.'.$row['pill']) }}</x-admin.pill>
                                <span class="material-symbols-outlined text-[20px] text-outline transition-transform group-hover:translate-x-0.5 rtl:-scale-x-100 rtl:group-hover:-translate-x-0.5" aria-hidden="true">chevron_right</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="flex flex-col items-center gap-space-xs py-space-lg text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-tertiary-fixed/30 text-on-tertiary-fixed-variant">
                        <span class="material-symbols-outlined text-[30px]" aria-hidden="true" style="font-variation-settings:'FILL' 1;">check_circle</span>
                    </span>
                    <p class="text-title-md font-title-md text-on-surface">{{ __('admin.dashboard.all_clear_title') }}</p>
                    <p class="text-body-md text-on-surface-variant">{{ __('admin.dashboard.all_clear_body') }}</p>
                </div>
            @endif
        </x-admin.panel>

        <x-admin.panel icon="currency_exchange" :title="__('admin.dashboard.by_currency_title')" :subtitle="$multi ? __('admin.dashboard.by_currency_sub') : null">
            @php
                $flow = [
                    ['escrow_releasable', 'escrow_releasable'],
                    ['paid_out', 'paid_out'],
                    ['refunds_outstanding', 'refunds_outstanding'],
                    ['penalties_outstanding', 'penalties_outstanding'],
                ];
            @endphp
            <div class="flex flex-col gap-space-md">
                @forelse ($currencies as $c)
                    <div>
                        @if ($multi)
                            <p class="mb-space-xs text-label-md font-label-md font-bold text-primary-container" dir="ltr">{{ $c }}</p>
                        @endif
                        <dl class="flex flex-col gap-space-xs">
                            @foreach ($flow as [$stat, $label])
                                <div class="flex items-center justify-between gap-space-sm text-body-md">
                                    <dt class="text-on-surface-variant">{{ __('admin.dashboard.'.$label) }}</dt>
                                    <dd class="font-bold text-on-surface" dir="ltr">{{ $money[$stat][$c]->format() }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($multi)
                            <dl class="mt-space-xs flex flex-col gap-space-xs border-t border-surface-variant/60 pt-space-xs">
                                @foreach ([['kpi_gmv', 'gmv'], ['kpi_gross', 'gross'], ['kpi_escrow', 'escrow_held'], ['kpi_fees', 'fees']] as [$label, $stat])
                                    <div class="flex items-center justify-between gap-space-sm text-body-md">
                                        <dt class="text-on-surface-variant">{{ __('admin.dashboard.'.$label) }}</dt>
                                        <dd class="font-bold text-on-surface" dir="ltr">{{ $money[$stat][$c]->format() }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                @empty
                    <p class="text-body-md text-on-surface-variant">—</p>
                @endforelse
            </div>
        </x-admin.panel>
    </div>

    {{-- 4. Marketplace / Users / Events --}}
    @php
        $panels = [
            ['storefront', 'marketplace', [
                ['listings_active', $listings['active'], null],
                ['listings_pending', $listings['pending_review'], 'admin.listings'],
                ['listings_sold', $listings['sold'], null],
                ['units_sold', $unitsSold, null],
            ]],
            ['groups', 'users', [
                ['users_total', $users['total'], null],
                ['users_buyers', $users['buyers'], null],
                ['users_sellers', $users['sellers'], null],
                ['users_verified', $users['verified'], null],
                ['users_blocked', $users['blocked'], null],
            ]],
            ['event', 'events', [
                ['events_published', $events['published'], null],
                ['events_draft', $events['draft'], null],
                ['events_upcoming', $events['upcoming'], null],
                ['events_past', $events['past'], null],
                ['events_featured', $events['featured'], null],
            ]],
        ];
    @endphp
    <div class="grid grid-cols-1 gap-space-md md:grid-cols-2 xl:grid-cols-3">
        @foreach ($panels as [$icon, $key, $rows])
            <x-admin.panel :icon="$icon" :title="__('admin.dashboard.'.$key.'_title')" :subtitle="__('admin.dashboard.'.$key.'_sub')">
                <dl class="flex flex-col divide-y divide-surface-variant/60">
                    @foreach ($rows as [$label, $count, $route])
                        <div class="flex items-center justify-between gap-space-sm py-space-sm first:pt-0 last:pb-0">
                            <dt class="text-body-md text-on-surface-variant">{{ __('admin.dashboard.'.$label) }}</dt>
                            <dd class="text-title-md font-title-md font-bold text-on-surface">
                                @if ($route && $count > 0)
                                    <a href="{{ route($route) }}" wire:navigate class="inline-flex items-center gap-space-xs text-secondary-container hover:underline focus-visible:outline-2 focus-visible:outline-primary-container">
                                        {{ $count }}
                                        <span class="material-symbols-outlined text-[18px] rtl:-scale-x-100" aria-hidden="true">arrow_forward</span>
                                    </a>
                                @else
                                    {{ $count }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.panel>
        @endforeach
    </div>
</div>

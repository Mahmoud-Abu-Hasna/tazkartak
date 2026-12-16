<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-dashboard';

    private const DAYS = 14;

    /** Order statuses that represent money actually received. */
    private const PAID_STATUSES = [
        Order::STATUS_PAID,
        Order::STATUS_ATTENDED,
        Order::STATUS_RELEASED,
    ];

    public function render()
    {
        $now = now();

        // ---- Money (always grouped by currency; never summed across currencies) ----
        $orderSums = Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->selectRaw('currency, SUM(subtotal_minor) as gmv, SUM(total_minor) as gross')
            ->groupBy('currency')
            ->get();

        $txSums = Transaction::query()
            ->selectRaw('currency, type, status, SUM(amount_minor) as total')
            ->selectRaw('SUM(CASE WHEN available_at IS NOT NULL AND available_at <= ? THEN amount_minor ELSE 0 END) as releasable', [$now])
            ->whereIn('type', [
                Transaction::TYPE_FEE, Transaction::TYPE_ESCROW_HOLD, Transaction::TYPE_PAYOUT,
                Transaction::TYPE_REFUND, Transaction::TYPE_PENALTY,
            ])
            ->groupBy('currency', 'type', 'status')
            ->get();

        $tx = fn (string $type, ?string $status, string $col = 'total') => $txSums
            ->filter(fn ($r) => $r->type === $type && ($status === null || $r->status === $status))
            ->groupBy('currency')
            ->map(fn ($rows) => (int) $rows->sum($col));

        $fees = $txSums
            ->filter(fn ($r) => $r->type === Transaction::TYPE_FEE && $r->status !== Transaction::STATUS_VOID)
            ->groupBy('currency')
            ->map(fn ($rows) => (int) $rows->sum('total'));
        $held = $tx(Transaction::TYPE_ESCROW_HOLD, Transaction::STATUS_PENDING);
        $releasable = $tx(Transaction::TYPE_ESCROW_HOLD, Transaction::STATUS_PENDING, 'releasable');
        $paidOut = $tx(Transaction::TYPE_PAYOUT, Transaction::STATUS_RELEASED);
        $refunds = $tx(Transaction::TYPE_REFUND, Transaction::STATUS_PENDING);
        $penalties = $tx(Transaction::TYPE_PENALTY, Transaction::STATUS_PENDING);

        $currencies = collect([
            $orderSums->pluck('currency'), $fees->keys(), $held->keys(), $paidOut->keys(),
            $refunds->keys(), $penalties->keys(),
        ])->flatten()->unique()->values();

        $primaryCurrency = $this->primaryCurrency($currencies->all());
        if ($primaryCurrency && ! $currencies->contains($primaryCurrency)) {
            $currencies->prepend($primaryCurrency);
        }

        $toMoneyMap = fn ($map) => $currencies->mapWithKeys(
            fn ($c) => [$c => Money::of((int) ($map[$c] ?? 0), $c)]
        )->all();

        $money = [
            'gmv' => $toMoneyMap($orderSums->pluck('gmv', 'currency')),
            'gross' => $toMoneyMap($orderSums->pluck('gross', 'currency')),
            'fees' => $toMoneyMap($fees),
            'escrow_held' => $toMoneyMap($held),
            'escrow_releasable' => $toMoneyMap($releasable),
            'paid_out' => $toMoneyMap($paidOut),
            'refunds_outstanding' => $toMoneyMap($refunds),
            'penalties_outstanding' => $toMoneyMap($penalties),
        ];

        // ---- Daily series (last 14 days, zero-filled) ----
        $start = Carbon::today()->subDays(self::DAYS - 1);
        $days = collect(range(0, self::DAYS - 1))->map(fn ($i) => $start->copy()->addDays($i)->toDateString());

        $signupRows = User::query()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');
        $signups = $days->map(fn ($d) => ['date' => $d, 'count' => (int) ($signupRows[$d] ?? 0)])->all();

        $revRows = Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->whereRaw('COALESCE(paid_at, created_at) >= ?', [$start])
            ->selectRaw('currency, DATE(COALESCE(paid_at, created_at)) as d, SUM(total_minor) as t')
            ->groupBy('currency', 'd')
            ->get();

        $revenueByCurrency = [];
        foreach ($currencies as $c) {
            $byDay = $revRows->where('currency', $c)->pluck('t', 'd');
            $revenueByCurrency[$c] = $days->map(fn ($d) => [
                'date' => $d,
                'money' => Money::of((int) ($byDay[$d] ?? 0), $c),
            ])->all();
        }

        // ---- Period-over-period deltas (flow metrics only; per currency, minor units) ----
        // current = [$start, now], previous = [$start - 14d, $start) — same boundary as the series above.
        $prevStart = $start->copy()->subDays(self::DAYS);
        $orderDate = 'COALESCE(paid_at, created_at)';

        $orderWin = Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->whereRaw("$orderDate >= ?", [$prevStart])
            ->selectRaw('currency')
            ->selectRaw("SUM(CASE WHEN $orderDate >= ? THEN subtotal_minor ELSE 0 END) as gmv_cur", [$start])
            ->selectRaw("SUM(CASE WHEN $orderDate < ? THEN subtotal_minor ELSE 0 END) as gmv_prev", [$start])
            ->selectRaw("SUM(CASE WHEN $orderDate >= ? THEN total_minor ELSE 0 END) as gross_cur", [$start])
            ->selectRaw("SUM(CASE WHEN $orderDate < ? THEN total_minor ELSE 0 END) as gross_prev", [$start])
            ->groupBy('currency')
            ->get()->keyBy('currency');

        $feeWin = Transaction::query()
            ->where('type', Transaction::TYPE_FEE)
            ->where('status', '!=', Transaction::STATUS_VOID)
            ->where('created_at', '>=', $prevStart)
            ->selectRaw('currency')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN amount_minor ELSE 0 END) as cur', [$start])
            ->selectRaw('SUM(CASE WHEN created_at < ? THEN amount_minor ELSE 0 END) as prev', [$start])
            ->groupBy('currency')
            ->get()->keyBy('currency');

        $makeDelta = function (int $cur, int $prev): ?array {
            if ($cur === 0 && $prev === 0) {
                return null;
            }
            if ($prev === 0) {
                return ['pct' => null, 'dir' => 'up', 'new' => true];
            }

            return [
                'pct' => (int) round(($cur - $prev) * 100 / $prev),
                'dir' => $cur >= $prev ? 'up' : 'down',
                'new' => false,
            ];
        };

        $deltas = ['gmv' => [], 'gross' => [], 'fees' => []];
        foreach ($currencies as $c) {
            $o = $orderWin[$c] ?? null;
            $f = $feeWin[$c] ?? null;
            $pairs = [
                'gmv' => [(int) ($o->gmv_cur ?? 0), (int) ($o->gmv_prev ?? 0)],
                'gross' => [(int) ($o->gross_cur ?? 0), (int) ($o->gross_prev ?? 0)],
                'fees' => [(int) ($f->cur ?? 0), (int) ($f->prev ?? 0)],
            ];
            foreach ($pairs as $stat => [$cu, $pr]) {
                if ($d = $makeDelta($cu, $pr)) {
                    $deltas[$stat][$c] = $d;
                }
            }
        }

        // ---- Marketplace ----
        $listingCounts = Listing::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $orderCounts = Order::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $unitsSold = (int) OrderItem::query()
            ->whereIn('order_id', Order::query()->select('id')->whereIn('status', self::PAID_STATUSES))
            ->sum('quantity');

        // ---- Users ----
        $u = User::query()->selectRaw(
            'COUNT(*) as total,
             SUM(CASE WHEN is_buyer = 1 THEN 1 ELSE 0 END) as buyers,
             SUM(CASE WHEN is_seller = 1 THEN 1 ELSE 0 END) as sellers,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as blocked,
             SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified',
            ['active', 'blocked']
        )->first();

        // ---- Events ----
        $e = Event::query()->selectRaw(
            'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft,
             SUM(CASE WHEN starts_at >= ? THEN 1 ELSE 0 END) as upcoming,
             SUM(CASE WHEN starts_at < ? THEN 1 ELSE 0 END) as past,
             SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured',
            ['published', 'draft', $now, $now]
        )->first();

        return view('livewire.admin.dashboard', [
            // Used by the "needs attention" queue in the view.
            'pendingListings' => (int) ($listingCounts[Listing::STATUS_PENDING] ?? 0),
            'pendingManualPayments' => Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count(),
            'openDisputes' => (int) ($orderCounts[Order::STATUS_DISPUTED] ?? 0),

            'primaryCurrency' => $primaryCurrency, // string|null
            'currencies' => $currencies->all(),    // string[]
            'money' => $money,                     // [stat => [currency => Money]]
            'revenueSeries' => $revenueByCurrency, // [currency => [['date','money'=>Money] x14]]
            'deltas' => $deltas,                   // [gmv|gross|fees => [currency => ['pct'=>?int,'dir','new'=>bool]]]
            'signupSeries' => $signups,           // [['date','count'] x14]
            'listings' => [
                'active' => (int) ($listingCounts[Listing::STATUS_ACCEPTED] ?? 0),
                'pending_review' => (int) ($listingCounts[Listing::STATUS_PENDING] ?? 0),
                'sold' => (int) ($listingCounts[Listing::STATUS_SOLD] ?? 0),
            ],
            'funnel' => [
                'paid' => (int) ($orderCounts[Order::STATUS_PAID] ?? 0),
                'attended' => (int) ($orderCounts[Order::STATUS_ATTENDED] ?? 0),
                'released' => (int) ($orderCounts[Order::STATUS_RELEASED] ?? 0),
                'disputed' => (int) ($orderCounts[Order::STATUS_DISPUTED] ?? 0),
            ],
            'unitsSold' => $unitsSold,
            'users' => [
                'total' => (int) $u->total,
                'buyers' => (int) $u->buyers,
                'sellers' => (int) $u->sellers,
                'active' => (int) $u->active,
                'blocked' => (int) $u->blocked,
                'verified' => (int) $u->verified,
            ],
            'events' => [
                'published' => (int) $e->published,
                'draft' => (int) $e->draft,
                'upcoming' => (int) $e->upcoming,
                'past' => (int) $e->past,
                'featured' => (int) $e->featured,
            ],
        ])->title(__('admin.dashboard.title'));
    }

    /** First active country's currency that has data/exists, else the most common order currency. */
    private function primaryCurrency(array $known): ?string
    {
        $fromCountry = Country::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->value('currency_code');
        if ($fromCountry) {
            return strtoupper($fromCountry);
        }

        $common = Order::query()
            ->selectRaw('currency, COUNT(*) as c')
            ->groupBy('currency')
            ->orderByDesc('c')
            ->value('currency');

        return $common ? strtoupper($common) : ($known[0] ?? null);
    }
}

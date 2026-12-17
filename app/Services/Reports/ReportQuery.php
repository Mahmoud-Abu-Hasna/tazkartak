<?php

namespace App\Services\Reports;

use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

/**
 * Single source for the Sales and Escrow report queries (preview + export).
 * Money stays integer minor units; every aggregate is grouped by currency — never crossed.
 */
final class ReportQuery
{
    /** Orders that represent real sales (same set the admin Orders screen lists). */
    public const SALES_STATUSES = [
        Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED,
        Order::STATUS_DISPUTED, Order::STATUS_REFUNDED,
    ];

    public const ORDER_STATUSES = [
        Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED,
        Order::STATUS_CANCELLED, Order::STATUS_REFUNDED, Order::STATUS_DISPUTED,
    ];

    public const TX_TYPES = [
        Transaction::TYPE_ESCROW_HOLD, Transaction::TYPE_PAYOUT, Transaction::TYPE_PENALTY,
        Transaction::TYPE_REFUND, Transaction::TYPE_FEE,
    ];

    public const TX_STATUSES = [
        Transaction::STATUS_PENDING, Transaction::STATUS_AVAILABLE,
        Transaction::STATUS_RELEASED, Transaction::STATUS_VOID,
    ];

    public const LISTING_STATUSES = [
        Listing::STATUS_PENDING, Listing::STATUS_ACCEPTED, Listing::STATUS_REJECTED,
        Listing::STATUS_SOLD, Listing::STATUS_WITHDRAWN,
    ];

    public const USER_ROLES = ['buyer', 'seller', 'admin'];

    /** Order statuses whose seller proceeds count as sales volume (net: refunded/pending/cancelled excluded). */
    public const VOLUME_ORDER_STATUSES = [
        Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED, Order::STATUS_DISPUTED,
    ];

    public const SALES_SUMS = ['subtotal_minor', 'discount_minor', 'vat_minor', 'service_fee_minor', 'total_minor'];

    public static function sales(ReportFilters $f): Builder
    {
        $q = Order::query()
            ->when(
                $f->status !== '' && in_array($f->status, self::ORDER_STATUSES, true),
                fn ($q) => $q->where('status', $f->status),
                fn ($q) => $q->whereIn('status', self::SALES_STATUSES),
            )
            ->when(trim($f->search) !== '', function ($q) use ($f) {
                $like = self::like($f->search);
                $q->where(fn ($w) => $w
                    ->where('order_number', 'like', $like)
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', $like))
                    ->orWhereHas('items.listing.event', fn ($e) => $e->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like)));
            });

        return self::scope($q, $f, 'items.listing.event', 'orders.created_at');
    }

    public static function escrow(ReportFilters $f): Builder
    {
        $q = Transaction::query()
            ->when($f->type !== '' && in_array($f->type, self::TX_TYPES, true), fn ($q) => $q->where('type', $f->type))
            ->when($f->status !== '' && in_array($f->status, self::TX_STATUSES, true), fn ($q) => $q->where('status', $f->status))
            // Rows and totals share one rule: voided rows are hidden unless a status filter is chosen.
            ->when($f->status === '', fn ($q) => $q->where('status', '!=', Transaction::STATUS_VOID))
            ->when(trim($f->search) !== '', function ($q) use ($f) {
                $like = self::like($f->search);
                $q->where(fn ($w) => $w
                    ->whereHas('order', fn ($o) => $o->where('order_number', 'like', $like))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)));
            });

        return self::scope($q, $f, 'order.items.listing.event', 'transactions.created_at');
    }

    /** Per-currency order totals: [currency => ['count'=>int, 'subtotal_minor'=>Money, ...]]. */
    public static function salesTotals(ReportFilters $f): array
    {
        // Net sales: refunded orders stay visible as rows (sales()) but are excluded from the sums.
        $rows = self::sales($f)->reorder()
            ->where('status', '!=', Order::STATUS_REFUNDED)
            ->selectRaw('currency, COUNT(*) as c, SUM(subtotal_minor) as subtotal_minor, SUM(discount_minor) as discount_minor, SUM(vat_minor) as vat_minor, SUM(service_fee_minor) as service_fee_minor, SUM(total_minor) as total_minor')
            ->groupBy('currency')->orderBy('currency')->get();

        $out = [];
        foreach ($rows as $r) {
            $cur = strtoupper($r->currency);
            $out[$cur] = ['count' => (int) $r->c];
            foreach (self::SALES_SUMS as $col) {
                $out[$cur][$col] = Money::of((int) $r->{$col}, $cur);
            }
        }

        return $out;
    }

    /**
     * Per-currency, per-type escrow totals: [currency => [type => ['count'=>int,'amount'=>Money]]].
     * Voided rows are excluded from totals unless the admin explicitly filters by a status.
     */
    public static function escrowTotals(ReportFilters $f): array
    {
        // escrow() already applies the void rule, so rows and totals always reconcile.
        $rows = self::escrow($f)->reorder()->selectRaw('currency, type, COUNT(*) as c, SUM(amount_minor) as total')
            ->groupBy('currency', 'type')->orderBy('currency')->orderBy('type')->get();

        $out = [];
        foreach ($rows as $r) {
            $cur = strtoupper($r->currency);
            $out[$cur][$r->type] = ['count' => (int) $r->c, 'amount' => Money::of((int) $r->total, $cur)];
        }

        return $out;
    }

    /** Listings filtered by location (via the event), date (listing created_at), status, search. */
    public static function listings(ReportFilters $f): Builder
    {
        $q = Listing::query()
            ->when($f->status !== '' && in_array($f->status, self::LISTING_STATUSES, true), fn ($q) => $q->where('listings.status', $f->status))
            ->when(trim($f->search) !== '', function ($q) use ($f) {
                $like = self::like($f->search);
                $q->where(fn ($w) => $w
                    ->whereHas('seller', fn ($s) => $s->where('name', 'like', $like))
                    ->orWhereHas('sector', fn ($s) => $s->where('code', 'like', $like))
                    ->orWhereHas('event', fn ($e) => $e->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like)));
            });

        return self::scope($q, $f, 'event', 'listings.created_at');
    }

    /**
     * Per-currency listing totals: [currency => ['count'=>int, 'value'=>Money (price x qty),
     * 'by_status'=>[status => ['count'=>int,'value'=>Money]]]]. Never crosses currencies.
     */
    public static function listingsTotals(ReportFilters $f): array
    {
        $rows = self::listings($f)->reorder()
            ->selectRaw('listings.currency as currency, listings.status as status, COUNT(*) as c, SUM(listings.price_minor * listings.quantity) as v')
            ->groupBy('listings.currency', 'listings.status')->orderBy('currency')->orderBy('status')->get();

        $out = [];
        foreach ($rows as $r) {
            $cur = strtoupper($r->currency);
            $out[$cur] ??= ['count' => 0, 'value_minor' => 0, 'by_status' => []];
            $out[$cur]['count'] += (int) $r->c;
            $out[$cur]['value_minor'] += (int) $r->v;
            $out[$cur]['by_status'][$r->status] = ['count' => (int) $r->c, 'value' => Money::of((int) $r->v, $cur)];
        }
        foreach ($out as $cur => $t) {
            $out[$cur]['value'] = Money::of($t['value_minor'], $cur);
            unset($out[$cur]['value_minor']);
        }

        return $out;
    }

    /**
     * Users filtered by search (name/email), registration date, role flag ($f->type) and — since users
     * carry their own country/city — country/city. The venue filter does not apply to users.
     */
    public static function users(ReportFilters $f): Builder
    {
        return User::query()
            ->when($f->type !== '' && in_array($f->type, self::USER_ROLES, true), fn ($q) => $q->where('users.is_'.$f->type, true))
            ->when(trim($f->search) !== '', function ($q) use ($f) {
                $like = self::like($f->search);
                $q->where(fn ($w) => $w->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like));
            })
            ->when($f->countryId, fn ($q) => $q->where('users.country_id', $f->countryId))
            ->when($f->cityId, fn ($q) => $q->where('users.city_id', $f->cityId))
            ->when($f->dateFrom !== '', fn ($q) => $q->whereDate('users.created_at', '>=', $f->dateFrom))
            ->when($f->dateTo !== '', fn ($q) => $q->whereDate('users.created_at', '<=', $f->dateTo));
    }

    /** Adds #listings and #sold counts (listings_count / sold_listings_count) to a users() query. */
    public static function withListingCounts(Builder $q): Builder
    {
        return $q->withCount([
            'listings',
            'listings as sold_listings_count' => fn ($l) => $l->where('status', Listing::STATUS_SOLD),
        ]);
    }

    /**
     * Seller sales volume per seller PER CURRENCY, in minor units: [userId => [currency => int]].
     * Sum of the seller's order-item line totals on net sales orders (VOLUME_ORDER_STATUSES).
     * $sellerIds may be an id array or a subquery builder.
     */
    public static function sellerVolumes(array|Builder $sellerIds): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::VOLUME_ORDER_STATUSES)
            ->whereIn('order_items.seller_id', $sellerIds)
            ->selectRaw('order_items.seller_id as seller_id, order_items.currency as currency, SUM(order_items.line_total_minor) as v')
            ->groupBy('order_items.seller_id', 'order_items.currency')->orderBy('currency')->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->seller_id][strtoupper($r->currency)] = (int) $r->v;
        }

        return $out;
    }

    /**
     * Users totals: ['registrations'=>int, 'sellers'=>int, 'volume'=>[currency => Money]].
     * Volume is summed per currency over the filtered users only.
     */
    public static function usersTotals(ReportFilters $f): array
    {
        $ids = self::users($f)->reorder()->select('users.id');
        $volume = [];
        foreach (self::sellerVolumes($ids) as $byCur) {
            foreach ($byCur as $cur => $minor) {
                $volume[$cur] = ($volume[$cur] ?? 0) + $minor;
            }
        }
        ksort($volume);
        $money = [];
        foreach ($volume as $cur => $minor) {
            $money[$cur] = Money::of($minor, $cur);
        }

        return [
            'registrations' => self::users($f)->reorder()->count(),
            'sellers' => self::users($f)->reorder()->where('users.is_seller', true)->count(),
            'volume' => $money,
        ];
    }

    /** Distinct currencies present for the filtered report ('sales'|'escrow'|'listings'|'users'), sorted. */
    public static function currencies(string $report, ReportFilters $f): array
    {
        if ($report === 'users') {
            $cur = [];
            foreach (self::sellerVolumes(self::users($f)->reorder()->select('users.id')) as $by) {
                $cur = array_merge($cur, array_keys($by));
            }
            $cur = array_values(array_unique($cur));
            sort($cur);

            return $cur;
        }

        $q = match ($report) {
            'sales' => self::sales($f),
            'listings' => self::listings($f),
            default => self::escrow($f),
        };

        return $q->reorder()->distinct()->orderBy('currency')->pluck('currency')
            ->map(fn ($c) => strtoupper($c))->unique()->values()->all();
    }

    /** Neutralize spreadsheet formula injection: prefix an apostrophe to text starting with = + - @ tab or CR. */
    public static function safeText(?string $v): ?string
    {
        if ($v === null || $v === '') {
            return $v;
        }

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }

    /** Numeric cell value in MAJOR units using the currency's own exponent (export only; never for math). */
    public static function major(int $minor, string $currency): int|float
    {
        $exp = Money::of(0, $currency)->exponent();

        return $exp === 0 ? $minor : round($minor / (10 ** $exp), $exp);
    }

    /** Excel number format matching the currency exponent, e.g. '#,##0.00' / '#,##0.000' / '#,##0'. */
    public static function numberFormat(string $currency): string
    {
        $exp = Money::of(0, $currency !== '' ? $currency : 'SAR')->exponent();

        return '#,##0'.($exp > 0 ? '.'.str_repeat('0', $exp) : '');
    }

    /** Localized review outcome of a listing: pending / accepted / rejected / none (withdrawn unreviewed). */
    public static function reviewLabel(Listing $l): string
    {
        $key = match (true) {
            $l->reviewed_at !== null && $l->status === Listing::STATUS_REJECTED => 'rejected',
            $l->reviewed_at !== null => 'accepted',
            $l->status === Listing::STATUS_PENDING => 'pending',
            default => 'none',
        };

        return __('admin.reports.review_'.$key);
    }

    /** Localized role labels: buyer/seller/admin flags plus any spatie role names. */
    public static function rolesLabel(User $u): string
    {
        $labels = [];
        foreach (self::USER_ROLES as $r) {
            if ($u->{'is_'.$r}) {
                $labels[] = __('admin.users.'.$r);
            }
        }
        foreach ($u->roles as $role) {
            $labels[] = $role->name;
        }

        return implode(', ', $labels);
    }

    /** True for the 120% double-use penalty row. */
    public static function isDoubleUse(Transaction $t): bool
    {
        return $t->type === Transaction::TYPE_PENALTY && ($t->meta['reason'] ?? null) === 'double_use';
    }

    /** Translated type label; the double-use penalty is labelled distinctly with its rate. */
    public static function typeLabel(Transaction $t): string
    {
        if (self::isDoubleUse($t)) {
            return __('admin.reports.type_double_use', ['pct' => intdiv((int) config('app.double_use_penalty_bps', 12000), 100)]);
        }

        return __('admin.reports.type_'.$t->type);
    }

    // NOTE: scope() and like() intentionally re-implement WithLocationFilters::applyLocationFilters /
    // likeTerm because this service runs without a Livewire component context. If the trait's
    // location/date rules change, both places must change.
    private static function scope(Builder $q, ReportFilters $f, string $eventPath, string $dateCol): Builder
    {
        return $q
            ->when($f->countryId, fn ($q) => $q->whereHas($eventPath, fn ($e) => $e->where('country_id', $f->countryId)))
            ->when($f->cityId, fn ($q) => $q->whereHas($eventPath.'.venue', fn ($v) => $v->where('city_id', $f->cityId)))
            ->when($f->venueId, fn ($q) => $q->whereHas($eventPath, fn ($e) => $e->where('venue_id', $f->venueId)))
            ->when($f->dateFrom !== '', fn ($q) => $q->whereDate($dateCol, '>=', $f->dateFrom))
            ->when($f->dateTo !== '', fn ($q) => $q->whereDate($dateCol, '<=', $f->dateTo));
    }

    private static function like(string $s): string
    {
        return '%'.addcslashes(trim($s), '%_\\').'%';
    }
}

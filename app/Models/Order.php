<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_ATTENDED = 'attended';
    public const STATUS_RELEASED = 'released';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_DISPUTED = 'disputed';

    /** Non-terminal states: the order can still move money or change the listing's fate. */
    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING, self::STATUS_PAID, self::STATUS_ATTENDED, self::STATUS_DISPUTED,
    ];

    protected $fillable = [
        'order_number', 'buyer_id', 'country_id', 'currency', 'payment_method_code', 'coupon_code',
        'subtotal_minor', 'discount_minor', 'vat_minor', 'service_fee_minor', 'total_minor',
        'status', 'reserved_until', 'paid_at', 'attended_confirmed_at', 'payout_released_at',
    ];

    protected $casts = [
        'subtotal_minor' => 'integer',
        'discount_minor' => 'integer',
        'vat_minor' => 'integer',
        'service_fee_minor' => 'integer',
        'total_minor' => 'integer',
        'reserved_until' => 'datetime',
        'paid_at' => 'datetime',
        'attended_confirmed_at' => 'datetime',
        'payout_released_at' => 'datetime',
        'issue_reported_at' => 'datetime',
        'issue_resolved_at' => 'datetime',
    ];

    public function discount(): Money
    {
        return Money::of($this->discount_minor, $this->currency);
    }

    public function total(): Money
    {
        return Money::of($this->total_minor, $this->currency);
    }

    public function subtotal(): Money
    {
        return Money::of($this->subtotal_minor, $this->currency);
    }

    public function vat(): Money
    {
        return Money::of($this->vat_minor, $this->currency);
    }

    public function serviceFee(): Money
    {
        return Money::of($this->service_fee_minor, $this->currency);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** A manual (bank/WhatsApp) payment has been submitted and awaits admin confirmation. */
    public function hasPendingManualPayment(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->payments->contains(fn ($p) => $p->status === Payment::STATUS_PENDING_REVIEW);
    }

    /** A buyer reported a problem that no admin has resolved yet (pauses scheduled auto-payout). */
    public function hasOpenIssue(): bool
    {
        return $this->issue_reported_at !== null && $this->issue_resolved_at === null;
    }

    /** Orders with no open buyer-reported issue. */
    public function scopeWithoutOpenIssue($query)
    {
        return $query->where(fn ($q) => $q->whereNull('issue_reported_at')->orWhereNotNull('issue_resolved_at'));
    }

    /** Orders with an open buyer-reported issue. */
    public function scopeWithOpenIssue($query)
    {
        return $query->whereNotNull('issue_reported_at')->whereNull('issue_resolved_at');
    }

    /**
     * Single source of truth for "payout is due": the order is attended AND has a pending
     * escrow-hold whose available_at has elapsed. Deliberately does NOT exclude open buyer
     * issues: the release command chains withoutOpenIssue() itself (an issue pauses AUTO payout),
     * while the admin "releasable" filter shows everything attended+due, issues included.
     */
    public function scopeReleasable($query)
    {
        return $query->where('status', self::STATUS_ATTENDED)
            ->whereHas('transactions', fn ($q) => $q
                ->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->where('status', Transaction::STATUS_PENDING)
                ->whereNotNull('available_at')
                ->where('available_at', '<=', now()));
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}

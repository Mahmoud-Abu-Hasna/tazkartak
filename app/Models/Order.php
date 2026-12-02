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

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}

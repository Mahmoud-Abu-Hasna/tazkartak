<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'code', 'type', 'value', 'currency', 'min_subtotal_minor',
        'starts_at', 'expires_at', 'max_redemptions', 'redeemed_count', 'is_active',
    ];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal_minor' => 'integer',
        'max_redemptions' => 'integer',
        'redeemed_count' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /** Look up an active coupon by (case-insensitive) code. */
    public static function findByCode(?string $code): ?self
    {
        $code = trim((string) $code);

        return $code === '' ? null : static::where('code', strtoupper($code))->first();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * Why this coupon cannot apply to an order of the given subtotal/currency, as a
     * lang key under checkout.coupon_*, or null when it is valid. Pure/server-side —
     * the client only ever supplies the code string.
     */
    public function reasonInvalidFor(int $subtotalMinor, string $currency): ?string
    {
        if (! $this->is_active) {
            return 'checkout.coupon_invalid';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'checkout.coupon_invalid';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'checkout.coupon_expired';
        }
        if ($this->max_redemptions !== null && $this->redeemed_count >= $this->max_redemptions) {
            return 'checkout.coupon_used_up';
        }
        if ($this->type === self::TYPE_FIXED && $this->currency !== $currency) {
            return 'checkout.coupon_currency';
        }
        if ($this->min_subtotal_minor && $subtotalMinor < $this->min_subtotal_minor) {
            return 'checkout.coupon_min';
        }

        return null;
    }

    public function isValidFor(int $subtotalMinor, string $currency): bool
    {
        return $this->reasonInvalidFor($subtotalMinor, $currency) === null;
    }

    /** Discount in minor units for a qualifying order, capped at the subtotal. */
    public function discountFor(int $subtotalMinor, string $currency): int
    {
        if (! $this->isValidFor($subtotalMinor, $currency)) {
            return 0;
        }

        $discount = $this->type === self::TYPE_PERCENT
            ? intdiv($subtotalMinor * min($this->value, 100), 100)
            : $this->value;

        return max(0, min($discount, $subtotalMinor));
    }
}

<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    public const STATUS_PENDING = 'pending_review';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SOLD = 'sold';
    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $fillable = [
        'event_id', 'event_sector_id', 'seller_id', 'quantity', 'is_adjacent',
        'price_minor', 'currency', 'seat_info_ar', 'seat_info_en', 'pdf_path',
        'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'is_adjacent' => 'boolean',
        'price_minor' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function price(): Money
    {
        return Money::of($this->price_minor, $this->currency);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    /** Localized free-text seat info (e.g. "Row 6, seats 14–15"). */
    public function seatInfo(): ?string
    {
        return app()->getLocale() === 'ar' ? $this->seat_info_ar : $this->seat_info_en;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(EventSector::class, 'event_sector_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

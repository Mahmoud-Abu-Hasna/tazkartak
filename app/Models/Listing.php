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

    /** Allowed listing-lifecycle transitions (guarded; see CLAUDE.md). */
    protected const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_WITHDRAWN],
        self::STATUS_ACCEPTED => [self::STATUS_SOLD, self::STATUS_WITHDRAWN],
        self::STATUS_REJECTED => [],
        self::STATUS_SOLD => [],
        self::STATUS_WITHDRAWN => [],
    ];

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    protected function transitionTo(string $status, array $attributes = []): void
    {
        if (! $this->canTransitionTo($status)) {
            throw new \DomainException("Illegal listing transition {$this->status} → {$status}.");
        }

        $this->forceFill($attributes + ['status' => $status])->save();
    }

    public function markAccepted(?int $reviewerId = null): void
    {
        $this->transitionTo(self::STATUS_ACCEPTED, [
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function markRejected(string $reason, ?int $reviewerId = null): void
    {
        $this->transitionTo(self::STATUS_REJECTED, [
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function markSold(): void
    {
        $this->transitionTo(self::STATUS_SOLD);
    }

    /** Withdraw, re-reading the status under a row lock so a concurrent sale/withdraw can't be missed. */
    public function withdraw(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            $current = static::whereKey($this->getKey())->lockForUpdate()->value('status');
            if ($current !== null) {
                $this->status = $current;
            }

            $this->transitionTo(self::STATUS_WITHDRAWN);
        });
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

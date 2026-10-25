<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const TYPE_ESCROW_HOLD = 'escrow_hold';
    public const TYPE_PAYOUT = 'payout';
    public const TYPE_PENALTY = 'penalty';
    public const TYPE_REFUND = 'refund';
    public const TYPE_FEE = 'fee';

    public const STATUS_PENDING = 'pending';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_RELEASED = 'released';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'order_id', 'user_id', 'type', 'amount_minor', 'currency',
        'status', 'available_at', 'meta',
    ];

    protected $casts = [
        'amount_minor' => 'integer',
        'available_at' => 'datetime',
        'meta' => 'array',
    ];

    public function amount(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

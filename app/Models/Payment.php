<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUS_INITIATED = 'initiated';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_id', 'gateway', 'gateway_reference', 'method_code',
        'amount_minor', 'currency', 'status', 'raw_response', 'paid_at',
    ];

    protected $casts = [
        'amount_minor' => 'integer',
        'raw_response' => 'array',
        'paid_at' => 'datetime',
    ];

    public function amount(): Money
    {
        return Money::of($this->amount_minor, $this->currency);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

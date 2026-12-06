<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_HANDLED = 'handled';

    protected $fillable = [
        'user_id', 'country_id', 'name', 'email', 'phone',
        'subject', 'message', 'reference', 'is_high_priority',
        'status', 'locale', 'is_handled', 'handled_at', 'handled_by',
    ];

    protected $casts = [
        'is_high_priority' => 'boolean',
        'is_handled' => 'boolean',
        'handled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}

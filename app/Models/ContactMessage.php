<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const STATUS_NEW = 'new';

    protected $fillable = [
        'user_id', 'country_id', 'name', 'email', 'phone',
        'subject', 'message', 'reference', 'is_high_priority',
        'status', 'locale',
    ];

    protected $casts = [
        'is_high_priority' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}

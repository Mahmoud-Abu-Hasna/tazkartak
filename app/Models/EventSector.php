<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventSector extends Model
{
    use Localizable;

    protected $fillable = [
        'event_id', 'code', 'name_ar', 'name_en', 'color',
        'base_price_minor', 'capacity', 'sort_order',
    ];

    protected $casts = [
        'base_price_minor' => 'integer',
        'capacity' => 'integer',
        'sort_order' => 'integer',
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    public function basePrice(): ?Money
    {
        if ($this->base_price_minor === null) {
            return null;
        }

        return Money::of($this->base_price_minor, $this->event->country->currency_code);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}

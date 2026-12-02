<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    use Localizable;

    protected $fillable = [
        'city_id', 'name_ar', 'name_en', 'address_ar', 'address_en',
        'latitude', 'longitude', 'map_svg', 'default_layout_key', 'is_active',
    ];

    /** Sector codes referenced by the floorplan SVG's data-sector areas. */
    public function mapSvgSectorCodes(): array
    {
        if (! $this->map_svg) {
            return [];
        }

        preg_match_all('/data-sector=["\']([^"\']+)["\']/', $this->map_svg, $m);

        return array_values(array_unique($m[1] ?? []));
    }

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_active' => 'boolean',
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    protected function address(): Attribute
    {
        return Attribute::get(fn () => $this->localized('address'));
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}

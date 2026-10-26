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
        'event_id', 'code', 'name_ar', 'name_en', 'color', 'shape',
        'base_price_minor', 'capacity', 'sort_order',
    ];

    protected $casts = [
        'base_price_minor' => 'integer',
        'capacity' => 'integer',
        'sort_order' => 'integer',
        'shape' => 'array',
    ];

    /**
     * Stadium-bowl geometry for one sector in a 400×300 viewBox: an elliptical
     * annular segment (a curved stand) around the central pitch, plus a label
     * anchor. Shared by the seeder and the backfill so the map stays data-driven.
     *
     * @return array{points:string, lx:float, ly:float}
     */
    public static function bowlShape(int $index, int $count): array
    {
        $cx = 200.0;
        $cy = 150.0;
        $rxIn = 62.0;
        $ryIn = 46.0;
        $rxOut = 150.0;
        $ryOut = 118.0;
        $gap = 4.0; // degrees between sectors

        $span = 360.0 / max($count, 1);
        $start = -90.0 + $index * $span + $gap / 2;
        $end = -90.0 + ($index + 1) * $span - $gap / 2;

        $pt = function (float $deg, float $rx, float $ry) use ($cx, $cy) {
            $r = deg2rad($deg);

            return round($cx + $rx * cos($r), 1).','.round($cy + $ry * sin($r), 1);
        };

        $steps = 6;
        $outer = [];
        $inner = [];
        for ($i = 0; $i <= $steps; $i++) {
            $deg = $start + ($end - $start) * ($i / $steps);
            $outer[] = $pt($deg, $rxOut, $ryOut);
            $inner[] = $pt($deg, $rxIn, $ryIn);
        }

        $points = implode(' ', array_merge($outer, array_reverse($inner)));

        $mid = deg2rad(($start + $end) / 2);
        $rxL = ($rxIn + $rxOut) / 2;
        $ryL = ($ryIn + $ryOut) / 2;

        return [
            'points' => $points,
            'lx' => round($cx + $rxL * cos($mid), 1),
            'ly' => round($cy + $ryL * sin($mid), 1),
        ];
    }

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

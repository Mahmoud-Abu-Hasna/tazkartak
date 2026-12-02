<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PaymentMethod extends Model
{
    use Localizable;

    protected $fillable = ['code', 'name_ar', 'name_en', 'is_active', 'is_manual', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_manual' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class)
            ->withPivot(['is_active', 'sort_order', 'config'])
            ->withTimestamps();
    }
}

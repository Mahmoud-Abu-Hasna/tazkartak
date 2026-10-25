<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    use Localizable;

    protected $fillable = [
        'code', 'name_ar', 'name_en', 'currency_code', 'currency_exponent',
        'vat_bps', 'default_locale', 'dial_code', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'currency_exponent' => 'integer',
        'vat_bps' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    public function paymentMethods(): BelongsToMany
    {
        return $this->belongsToMany(PaymentMethod::class)
            ->withPivot(['is_active', 'sort_order'])
            ->withTimestamps();
    }

    public function activePaymentMethods(): BelongsToMany
    {
        return $this->paymentMethods()
            ->wherePivot('is_active', true)
            ->where('payment_methods.is_active', true)
            ->orderBy('country_payment_method.sort_order');
    }
}

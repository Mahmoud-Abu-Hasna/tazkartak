<?php

namespace App\Models;

use App\Models\Concerns\Localizable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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

    /** Emoji flag derived from the ISO country code (e.g. "SA" → 🇸🇦). */
    protected function flag(): Attribute
    {
        return Attribute::get(function () {
            $code = strtoupper((string) $this->code);

            if (! preg_match('/^[A-Z]{2}$/', $code)) {
                return '';
            }

            return collect(str_split($code))
                ->map(fn ($letter) => mb_chr(127397 + ord($letter)))
                ->implode('');
        });
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /** Venues ("places") in this country, through its cities. */
    public function venues(): HasManyThrough
    {
        return $this->hasManyThrough(Venue::class, City::class);
    }

    public function paymentMethods(): BelongsToMany
    {
        return $this->belongsToMany(PaymentMethod::class)
            ->withPivot(['is_active', 'sort_order', 'config'])
            ->withTimestamps();
    }

    /**
     * Per-country details for a (manual) payment method — bank account, WhatsApp number,
     * bilingual instructions — decoded from the pivot `config` JSON. Empty array if none.
     */
    public function paymentMethodConfig(string $methodCode): array
    {
        // Uses the (lazily loaded, then cached) relation — no fresh query per call.
        $method = $this->paymentMethods->firstWhere('code', $methodCode);
        $raw = $method?->pivot?->config;

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return is_array($raw) ? $raw : [];
    }

    public function activePaymentMethods(): BelongsToMany
    {
        return $this->paymentMethods()
            ->wherePivot('is_active', true)
            ->where('payment_methods.is_active', true)
            ->orderBy('country_payment_method.sort_order');
    }
}

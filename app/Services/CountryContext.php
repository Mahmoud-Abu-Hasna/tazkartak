<?php

namespace App\Services;

use App\Models\Country;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Resolves the active country for the current request and exposes everything that is
 * country-driven: currency, VAT, active payment methods, and the set of visible
 * cities/venues/events. Nothing Saudi-specific is hardcoded — it all reads from the
 * resolved `countries` row.
 */
class CountryContext
{
    protected ?Country $country = null;

    protected const SESSION_KEY = 'country_id';

    /** The active country (session selection → first active → null). Cached per request. */
    public function current(): ?Country
    {
        if ($this->country !== null) {
            return $this->country;
        }

        $id = Session::get(self::SESSION_KEY);

        $query = Country::where('is_active', true);

        $this->country = ($id ? (clone $query)->whereKey($id)->first() : null)
            ?? $query->orderBy('sort_order')->first();

        return $this->country;
    }

    public function setCountry(Country|int|string $country): void
    {
        $model = $country instanceof Country
            ? $country
            : (is_numeric($country)
                ? Country::whereKey($country)->first()
                : Country::where('code', strtoupper($country))->first());

        if ($model) {
            $this->country = $model;
            Session::put(self::SESSION_KEY, $model->id);
        }
    }

    public function currencyCode(): string
    {
        return $this->current()?->currency_code ?? config('app.default_currency', 'SAR');
    }

    public function vatBps(): int
    {
        return $this->current()?->vat_bps ?? 0;
    }

    /** Active payment methods for the current country, ordered. */
    public function paymentMethods(): Collection
    {
        return $this->current()?->activePaymentMethods()->get() ?? collect();
    }

    /** Build a Money value in the current country's currency from minor units. */
    public function money(int $minor): Money
    {
        return Money::of($minor, $this->currencyCode());
    }

    /** Add VAT to a base amount (minor units), returning [net, vat, gross]. */
    public function withVat(int $netMinor): array
    {
        $vat = (int) intdiv($netMinor * $this->vatBps() + 5000, 10000);

        return [
            'net' => $netMinor,
            'vat' => $vat,
            'gross' => $netMinor + $vat,
        ];
    }
}

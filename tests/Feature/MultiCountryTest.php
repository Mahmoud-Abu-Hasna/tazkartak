<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Event;
use App\Services\CountryContext;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiCountryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_country_context_follows_the_active_country(): void
    {
        $ctx = app(CountryContext::class);

        foreach (['SA', 'AE', 'KW'] as $code) {
            $country = Country::where('code', $code)->firstOrFail();
            $ctx->setCountry($code);

            $this->assertSame($country->currency_code, $ctx->currencyCode());
            $this->assertSame((int) $country->vat_bps, $ctx->vatBps());
            $this->assertEqualsCanonicalizing(
                $country->activePaymentMethods()->pluck('code')->all(),
                $ctx->paymentMethods()->pluck('code')->all(),
            );
            $this->assertSame(
                Event::where('country_id', $country->id)->where('status', 'published')->count(),
                $ctx->visibleEvents()->count(),
            );
        }
    }

    public function test_payment_methods_are_country_specific(): void
    {
        $sa = Country::where('code', 'SA')->first()->activePaymentMethods()->pluck('code');
        $kw = Country::where('code', 'KW')->first()->activePaymentMethods()->pluck('code');

        $this->assertTrue($sa->contains('mada'));
        $this->assertFalse($sa->contains('knet'));
        $this->assertTrue($kw->contains('knet'));   // KNET only in Kuwait
        $this->assertFalse($kw->contains('mada'));  // mada only in Saudi
    }

    public function test_money_formats_with_the_currencys_own_exponent(): void
    {
        // KWD has 3 minor digits, SAR has 2 — the same minor value formats differently.
        $this->assertSame(3, Money::of(27500, 'KWD')->exponent());
        $this->assertSame(2, Money::of(27500, 'SAR')->exponent());

        // Meaningful fractions render to the currency's own precision (KWD 3, SAR 2).
        $this->assertStringContainsString('27.505', Money::of(27505, 'KWD')->format('en'));
        $this->assertStringContainsString('275.25', Money::of(27525, 'SAR')->format('en'));

        // Insignificant trailing zeros are dropped ("275" not "275.00", "27.5" not "27.500").
        $this->assertStringContainsString('275', Money::of(27500, 'SAR')->format('en'));
        $this->assertStringNotContainsString('275.00', Money::of(27500, 'SAR')->format('en'));
        $this->assertStringContainsString('27.5', Money::of(27500, 'KWD')->format('en'));
        $this->assertStringNotContainsString('27.500', Money::of(27500, 'KWD')->format('en'));
    }

    public function test_vat_differs_per_country(): void
    {
        $ctx = app(CountryContext::class);

        $ctx->setCountry('SA');
        $this->assertSame(1500, $ctx->vatBps()); // 15%

        $ctx->setCountry('KW');
        $this->assertSame(0, $ctx->vatBps()); // no VAT

        // VAT helper uses the active country's rate on a net amount.
        $ctx->setCountry('AE');
        [$net, $vat, $gross] = array_values($ctx->withVat(100000));
        $this->assertSame(100000, $net);
        $this->assertSame(5000, $vat); // 5% of 100000 minor
        $this->assertSame(105000, $gross);
    }
}

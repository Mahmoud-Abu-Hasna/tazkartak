<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Models\Event;
use App\Models\Listing;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Phase 5 — storefront multi-country & listing integrity (U3–U10). */
class StorefrontIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    // ---- 5.2 Category price bands --------------------------------------------------------

    public function test_category_bands_scale_with_a_three_decimal_currency(): void
    {
        app(CountryContext::class)->setCountry('KW'); // KWD, exponent 3
        $event = Event::where('title_en', 'The Big Family Show')->firstOrFail();
        // One 300 KWD listing (300 000 minor) must land in "mid" (200–500 KWD), not "premium".
        $event->listings()->where('status', Listing::STATUS_ACCEPTED)->update(['price_minor' => 300000]);

        $titles = fn (string $band) => Livewire::test(Category::class, ['slug' => 'family'])
            ->set('band', $band)->viewData('events')->pluck('title_en')->all();

        $this->assertContains('The Big Family Show', $titles('mid'));
        $this->assertNotContains('The Big Family Show', $titles('premium'));
        $this->assertNotContains('The Big Family Show', $titles('value'));

        $event->listings()->where('status', Listing::STATUS_ACCEPTED)->update(['price_minor' => 44000]); // 44 KWD
        $this->assertContains('The Big Family Show', $titles('value'));
        $this->assertNotContains('The Big Family Show', $titles('mid'));
    }

    public function test_category_bands_unchanged_for_two_decimal_currency(): void
    {
        app(CountryContext::class)->setCountry('SA');
        $titles = fn (string $band) => Livewire::test(Category::class, ['slug' => 'sports'])
            ->set('band', $band)->viewData('events')->pluck('title_en')->all();

        // Saudi Classic has a 440 SAR (44000) and 660 SAR (66000) listing → mid and premium, not value.
        $this->assertContains('Saudi Classic', $titles('mid'));
        $this->assertContains('Saudi Classic', $titles('premium'));
    }
}

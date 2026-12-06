<?php

namespace Tests\Feature;

use App\Livewire\Admin\Geography;
use App\Livewire\Sell\Wizard;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Gaps beyond AdminGeographyTest / MultiCountryTest: each lock trigger, VAT stays editable, exponent drives stored money. */
class CurrencyLockAndExponentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    protected function blankCountry(): Country
    {
        return Country::create(['code' => 'QA', 'name_ar' => 'قطر', 'name_en' => 'Qatar', 'currency_code' => 'QAR', 'currency_exponent' => 2, 'vat_bps' => 0, 'default_locale' => 'ar', 'is_active' => false, 'sort_order' => 50]);
    }

    public function test_seeded_countries_carry_the_expected_currency_and_exponent(): void
    {
        $expected = ['SA' => ['SAR', 2], 'AE' => ['AED', 2], 'KW' => ['KWD', 3]];

        foreach ($expected as $code => [$currency, $exp]) {
            $c = Country::where('code', $code)->firstOrFail();
            $this->assertSame($currency, $c->currency_code);
            $this->assertSame($exp, (int) $c->currency_exponent);
        }
    }

    public function test_a_listing_alone_locks_the_currency(): void
    {
        // Strip sector pricing so only the Listing rows can trigger the lock.
        $c = Country::where('code', 'SA')->firstOrFail();
        EventSector::whereHas('event', fn ($q) => $q->where('country_id', $c->id))->update(['base_price_minor' => null]);
        $this->assertTrue(Listing::whereHas('event', fn ($q) => $q->where('country_id', $c->id))->exists());

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertViewHas('currencyLocked', true)
            ->set('form.currency_exponent', 3)
            ->call('saveCountry')
            ->assertHasErrors('form.currency_code');

        $this->assertSame(2, (int) $c->fresh()->currency_exponent);
    }

    public function test_an_order_alone_locks_the_currency(): void
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->firstOrFail();
        $c = $listing->event->country;
        app(OrderService::class)->reserve($listing, User::factory()->create());

        // Remove every other trigger.
        EventSector::whereHas('event', fn ($q) => $q->where('country_id', $c->id))->update(['base_price_minor' => null]);
        $this->assertGreaterThan(0, \App\Models\Order::where('country_id', $c->id)->count());

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertViewHas('currencyLocked', true)
            ->set('form.currency_code', 'USD')
            ->call('saveCountry')
            ->assertHasErrors('form.currency_code');

        $this->assertSame($listing->event->country->currency_code, $c->fresh()->currency_code);
    }

    public function test_vat_and_other_fields_stay_editable_while_the_currency_is_locked(): void
    {
        $c = Country::where('code', 'SA')->firstOrFail();

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertViewHas('currencyLocked', true)
            ->set('form.vat_bps', 1000)
            ->set('form.name_en', 'Saudi Arabia (edited)')
            ->call('saveCountry')
            ->assertHasNoErrors();

        $this->assertSame(1000, (int) $c->fresh()->vat_bps);
        $this->assertSame('SAR', $c->fresh()->currency_code);
        $this->assertSame(2, (int) $c->fresh()->currency_exponent);
    }

    public function test_changing_only_the_exponent_is_locked_too_and_the_lock_does_not_leak_to_clean_countries(): void
    {
        $kw = Country::where('code', 'KW')->firstOrFail();

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $kw->id)
            ->set('form.currency_exponent', 2)
            ->call('saveCountry')
            ->assertHasErrors('form.currency_code');
        $this->assertSame(3, (int) $kw->fresh()->currency_exponent);

        $qa = $this->blankCountry();
        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $qa->id)
            ->assertViewHas('currencyLocked', false);
    }

    public function test_seller_price_is_stored_with_the_event_countrys_exponent(): void
    {
        $expected = ['SA' => [2, 'SAR'], 'AE' => [2, 'AED'], 'KW' => [3, 'KWD']];

        foreach ($expected as $code => [$exp, $currency]) {
            $country = Country::where('code', $code)->firstOrFail();
            $event = Event::where('country_id', $country->id)->where('starts_at', '>', now()->addDay())->with('sectors')->firstOrFail();
            $sector = $event->sectors->first();
            $seller = User::factory()->create();

            Livewire::actingAs($seller)->test(Wizard::class)
                ->set('event_id', $event->id)->call('nextStep')
                ->set('event_sector_id', $sector->id)->set('price', 12)->set('quantity', 1)->call('nextStep')
                ->set('pdfs.0', UploadedFile::fake()->createWithContent('t.pdf', "%PDF-1.4\n%%EOF"))
                ->call('submit')
                ->assertSet('done', true);

            $listing = Listing::where('seller_id', $seller->id)->firstOrFail();
            $this->assertSame(12 * (10 ** $exp), (int) $listing->price_minor, $code);
            $this->assertSame($currency, $listing->currency, $code);
        }
    }
}

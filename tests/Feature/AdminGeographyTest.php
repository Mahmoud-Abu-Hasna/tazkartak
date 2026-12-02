<?php

namespace Tests\Feature;

use App\Livewire\Admin\Geography;
use App\Livewire\Admin\GeographyCities;
use App\Models\City;
use App\Models\Country;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminGeographyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_admin_can_add_a_city(): void
    {
        $country = Country::where('code', 'SA')->firstOrFail();

        Livewire::actingAs($this->admin())->test(GeographyCities::class, ['country' => $country])
            ->set('newCity.name_ar', 'الدمام')
            ->set('newCity.name_en', 'Dammam')
            ->call('addCity')
            ->assertHasNoErrors();

        $city = City::where('name_en', 'Dammam')->first();
        $this->assertNotNull($city);
        $this->assertTrue($city->is_active);
    }

    public function test_cannot_delete_a_city_with_venues(): void
    {
        $venue = Venue::first();
        $this->assertNotNull($venue);

        Livewire::actingAs($this->admin())->test(GeographyCities::class, ['country' => $venue->city->country])
            ->call('deleteCity', $venue->city_id);

        $this->assertDatabaseHas('cities', ['id' => $venue->city_id]); // blocked (has venues)
    }

    public function test_admin_can_delete_an_empty_city(): void
    {
        $country = Country::first();
        $city = City::create(['country_id' => $country->id, 'name_ar' => 'فارغة', 'name_en' => 'Empty City', 'is_active' => true, 'sort_order' => 99]);

        Livewire::actingAs($this->admin())->test(GeographyCities::class, ['country' => $country])->call('deleteCity', $city->id);

        $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    }

    public function test_cannot_touch_a_city_of_another_country(): void
    {
        $city = City::where('country_id', '!=', Country::first()->id)->first() ?? City::create(['country_id' => Country::orderByDesc('id')->first()->id, 'name_ar' => 'x', 'name_en' => 'X', 'is_active' => true, 'sort_order' => 1]);

        Livewire::actingAs($this->admin())->test(GeographyCities::class, ['country' => Country::first()])
            ->call('toggleCity', $city->id)
            ->assertStatus(404);
    }

    public function test_cities_page_renders_for_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/geography/'.Country::first()->id.'/cities')->assertOk();
    }

    public function test_geography_page_renders_for_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/geography')->assertOk();
    }

    protected function countryForm(array $o = []): array
    {
        return array_merge(['code' => 'qa', 'name_ar' => 'قطر', 'name_en' => 'Qatar', 'currency_code' => 'qar', 'currency_exponent' => 2, 'vat_bps' => 0, 'default_locale' => 'ar', 'dial_code' => '+974', 'sort_order' => 9, 'is_active' => true], $o);
    }

    public function test_admin_can_add_a_country(): void
    {
        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('createCountry')
            ->set('form', $this->countryForm())
            ->call('saveCountry')
            ->assertHasNoErrors()
            ->assertSet('editingCountryId', null);

        $c = Country::where('code', 'QA')->first();
        $this->assertNotNull($c);
        $this->assertSame('QAR', $c->currency_code);
    }

    public function test_duplicate_country_code_is_rejected(): void
    {
        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('createCountry')
            ->set('form', $this->countryForm(['code' => 'sa']))
            ->call('saveCountry')
            ->assertHasErrors(['form.code']);
    }

    public function test_admin_can_edit_a_country(): void
    {
        $c = Country::where('code', 'SA')->firstOrFail();

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertSet('form.code', 'SA')
            ->set('form.vat_bps', 1200)
            ->set('form.name_en', 'KSA')
            ->call('saveCountry')
            ->assertHasNoErrors();

        $c->refresh();
        $this->assertSame(1200, $c->vat_bps);
        $this->assertSame('KSA', $c->name_en);
    }

    public function test_toggle_country_active_flips_state(): void
    {
        $c = Country::where('code', 'SA')->firstOrFail();
        $was = (bool) $c->is_active;

        Livewire::actingAs($this->admin())->test(Geography::class)->call('toggleCountryActive', $c->id);

        $this->assertSame(! $was, (bool) $c->fresh()->is_active);
    }

    public function test_currency_is_locked_for_country_with_priced_data(): void
    {
        $c = Country::where('code', 'SA')->firstOrFail();
        $this->assertTrue(\App\Models\EventSector::whereNotNull('base_price_minor')
            ->whereHas('event', fn ($q) => $q->where('country_id', $c->id))->exists());
        $orig = $c->currency_code;

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertViewHas('currencyLocked', true)
            ->set('form.currency_code', 'USD')
            ->call('saveCountry')
            ->assertHasErrors(['form.currency_code'])
            ->set('form.currency_code', $orig)
            ->set('form.currency_exponent', 3)
            ->call('saveCountry')
            ->assertHasErrors(['form.currency_code']);

        $this->assertSame($orig, $c->fresh()->currency_code);
    }

    public function test_currency_can_change_for_country_without_data(): void
    {
        $c = Country::create(['code' => 'QA', 'name_ar' => 'قطر', 'name_en' => 'Qatar', 'currency_code' => 'QAR', 'currency_exponent' => 2, 'vat_bps' => 0, 'default_locale' => 'ar', 'is_active' => false, 'sort_order' => 50]);

        Livewire::actingAs($this->admin())->test(Geography::class)
            ->call('editCountry', $c->id)
            ->assertViewHas('currencyLocked', false)
            ->set('form.currency_code', 'usd')
            ->set('form.currency_exponent', 3)
            ->call('saveCountry')
            ->assertHasNoErrors();

        $this->assertSame('USD', $c->fresh()->currency_code);
        $this->assertSame(3, $c->fresh()->currency_exponent);
    }
}

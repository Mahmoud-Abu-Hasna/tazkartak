<?php

namespace Tests\Feature;

use App\Livewire\Admin\Places as AdminPlaces;
use App\Models\City;
use App\Models\Country;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPlacesTest extends TestCase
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

    public function test_admin_can_add_a_city_and_a_venue(): void
    {
        $country = Country::where('code', 'SA')->firstOrFail();

        $component = Livewire::actingAs($this->admin())->test(AdminPlaces::class)
            ->set('newCity.country_id', $country->id)
            ->set('newCity.name_ar', 'الدمام')
            ->set('newCity.name_en', 'Dammam')
            ->call('addCity')
            ->assertHasNoErrors();

        $city = City::where('name_en', 'Dammam')->first();
        $this->assertNotNull($city);
        $this->assertTrue($city->is_active);

        $component->set('newVenue.city_id', $city->id)
            ->set('newVenue.name_ar', 'ملعب الاختبار')
            ->set('newVenue.name_en', 'Test Arena')
            ->call('addVenue')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('venues', ['name_en' => 'Test Arena', 'city_id' => $city->id]);
    }

    public function test_cannot_delete_a_city_with_venues_or_a_venue_with_events(): void
    {
        // A seeded venue that has an event, and its city.
        $venue = Venue::withCount('events')->has('events')->first();
        $this->assertNotNull($venue);

        Livewire::actingAs($this->admin())->test(AdminPlaces::class)
            ->call('deleteVenue', $venue->id);
        $this->assertDatabaseHas('venues', ['id' => $venue->id]); // blocked (has events)

        Livewire::actingAs($this->admin())->test(AdminPlaces::class)
            ->call('deleteCity', $venue->city_id);
        $this->assertDatabaseHas('cities', ['id' => $venue->city_id]); // blocked (has venues)
    }

    public function test_admin_can_delete_an_empty_city(): void
    {
        $city = City::create(['country_id' => Country::first()->id, 'name_ar' => 'فارغة', 'name_en' => 'Empty City', 'is_active' => true, 'sort_order' => 99]);

        Livewire::actingAs($this->admin())->test(AdminPlaces::class)->call('deleteCity', $city->id);

        $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    }

    public function test_places_page_renders_for_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/places')->assertOk();
    }
}

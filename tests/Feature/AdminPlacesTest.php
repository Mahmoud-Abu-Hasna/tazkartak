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

    public function test_admin_can_add_a_venue(): void
    {
        $city = City::firstOrFail();

        Livewire::actingAs($this->admin())->test(AdminPlaces::class)
            ->set('newVenue.city_id', $city->id)
            ->set('newVenue.name_ar', 'ملعب الاختبار')
            ->set('newVenue.name_en', 'Test Arena')
            ->call('addVenue')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('venues', ['name_en' => 'Test Arena', 'city_id' => $city->id]);
    }

    public function test_cannot_delete_a_venue_with_events(): void
    {
        $venue = Venue::withCount('events')->has('events')->first();
        $this->assertNotNull($venue);

        Livewire::actingAs($this->admin())->test(AdminPlaces::class)
            ->call('deleteVenue', $venue->id);
        $this->assertDatabaseHas('venues', ['id' => $venue->id]); // blocked (has events)
    }

    public function test_places_page_renders_for_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin/places')->assertOk();
    }
}

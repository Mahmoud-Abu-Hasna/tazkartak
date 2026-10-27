<?php

namespace App\Livewire\Admin;

use App\Models\City;
use App\Models\Country;
use App\Models\Venue;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Places extends Component
{
    public array $newCity = ['country_id' => null, 'name_ar' => '', 'name_en' => ''];
    public array $newVenue = ['city_id' => null, 'name_ar' => '', 'name_en' => ''];

    // ── Cities ───────────────────────────────────────────────────────────────
    public function addCity(): void
    {
        $data = $this->validate([
            'newCity.country_id' => ['required', 'exists:countries,id'],
            'newCity.name_ar' => ['required', 'string', 'max:255'],
            'newCity.name_en' => ['required', 'string', 'max:255'],
        ])['newCity'];

        City::create($data + [
            'is_active' => true,
            'sort_order' => (int) City::where('country_id', $data['country_id'])->max('sort_order') + 1,
        ]);

        $this->newCity = ['country_id' => null, 'name_ar' => '', 'name_en' => ''];
        session()->flash('admin_status', __('admin.saved'));
    }

    public function toggleCity(int $id): void
    {
        $city = City::findOrFail($id);
        $city->forceFill(['is_active' => ! $city->is_active])->save();
    }

    public function deleteCity(int $id): void
    {
        $city = City::withCount('venues')->findOrFail($id);

        if ($city->venues_count > 0) {
            session()->flash('admin_error', __('admin.places.has_venues'));

            return;
        }

        $city->delete();
        session()->flash('admin_status', __('admin.deleted'));
    }

    // ── Venues ───────────────────────────────────────────────────────────────
    public function addVenue(): void
    {
        $data = $this->validate([
            'newVenue.city_id' => ['required', 'exists:cities,id'],
            'newVenue.name_ar' => ['required', 'string', 'max:255'],
            'newVenue.name_en' => ['required', 'string', 'max:255'],
        ])['newVenue'];

        Venue::create($data + ['is_active' => true]);

        $this->newVenue = ['city_id' => null, 'name_ar' => '', 'name_en' => ''];
        session()->flash('admin_status', __('admin.saved'));
    }

    public function toggleVenue(int $id): void
    {
        $venue = Venue::findOrFail($id);
        $venue->forceFill(['is_active' => ! $venue->is_active])->save();
    }

    public function deleteVenue(int $id): void
    {
        $venue = Venue::withCount('events')->findOrFail($id);

        if ($venue->events_count > 0) {
            session()->flash('admin_error', __('admin.places.has_events'));

            return;
        }

        $venue->delete();
        session()->flash('admin_status', __('admin.deleted'));
    }

    public function render()
    {
        return view('livewire.admin.places', [
            'countries' => Country::orderBy('sort_order')->get(),
            'cities' => City::with('country')->withCount('venues')->orderBy('country_id')->orderBy('sort_order')->get(),
            'venues' => Venue::with('city.country')->withCount('events')->orderBy('city_id')->get(),
        ])->title(__('admin.places.title'));
    }
}

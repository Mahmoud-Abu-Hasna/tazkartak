<?php

namespace App\Livewire\Admin;

use App\Models\City;
use App\Models\Country;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class GeographyCities extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-geography';

    public Country $country;

    /** Add-city form state (the country is implicit). */
    public array $newCity = ['name_ar' => '', 'name_en' => ''];

    public function mount(Country $country): void
    {
        $this->country = $country;
    }

    public function addCity(): void
    {
        $this->authorizeManage('manage-geography');
        $data = $this->validate([
            'newCity.name_ar' => ['required', 'string', 'max:255'],
            'newCity.name_en' => ['required', 'string', 'max:255'],
        ])['newCity'];

        City::create($data + [
            'country_id' => $this->country->id,
            'is_active' => true,
            'sort_order' => (int) City::where('country_id', $this->country->id)->max('sort_order') + 1,
        ]);

        $this->newCity = ['name_ar' => '', 'name_en' => ''];
        session()->flash('admin_status', __('admin.saved'));
    }

    public function toggleCity(int $id): void
    {
        $this->authorizeManage('manage-geography');
        $city = $this->country->cities()->findOrFail($id);
        $city->forceFill(['is_active' => ! $city->is_active])->save();
    }

    public function deleteCity(int $id): void
    {
        $this->authorizeManage('manage-geography');
        $city = $this->country->cities()->withCount('venues')->findOrFail($id);

        if ($city->venues_count > 0) {
            session()->flash('admin_error', __('admin.places.has_venues'));

            return;
        }

        $city->delete();
        session()->flash('admin_status', __('admin.deleted'));
    }

    public function render()
    {
        $cities = $this->country->cities()
            ->withCount('venues')
            ->with(['venues' => fn ($q) => $q->withCount('events')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('livewire.admin.geography-cities', ['cities' => $cities])
            ->title(__('admin.geography.cities_title', ['country' => $this->country->name]));
    }
}

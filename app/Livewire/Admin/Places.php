<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Models\Venue;
use App\Support\SeatMap\TemplateRegistry;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Places extends Component
{
    use WithLocationFilters;

    protected string $permission = 'view-places';

    public array $newVenue = ['city_id' => null, 'name_ar' => '', 'name_en' => ''];

    /** Venue currently being edited (null = none). */
    public ?int $editingVenueId = null;
    public ?string $default_layout_key = null;

    // ── Venues ───────────────────────────────────────────────────────────────
    public function addVenue(): void
    {
        $this->authorizeManage('manage-places');
        $data = $this->validate([
            'newVenue.city_id' => ['required', 'exists:cities,id'],
            'newVenue.name_ar' => ['required', 'string', 'max:255'],
            'newVenue.name_en' => ['required', 'string', 'max:255'],
        ])['newVenue'];

        Venue::create($data + ['is_active' => true]);

        $this->newVenue = ['city_id' => null, 'name_ar' => '', 'name_en' => ''];
        session()->flash('admin_status', __('admin.saved'));
    }

    /**
     * Minimal venue edit surface (only the default seat-map layout today).
     * Frontend: set $editingVenueId via editVenue($id), bind select to $default_layout_key,
     * call saveVenue(); cancelVenueEdit() clears.
     */
    public function editVenue(int $id): void
    {
        $venue = Venue::findOrFail($id);
        $this->editingVenueId = $venue->id;
        $this->default_layout_key = $venue->default_layout_key;
    }

    public function cancelVenueEdit(): void
    {
        $this->reset(['editingVenueId', 'default_layout_key']);
    }

    public function saveVenue(): void
    {
        $this->authorizeManage('manage-places');
        abort_unless($this->editingVenueId, 403);

        $data = $this->validate([
            'default_layout_key' => ['nullable', Rule::in(array_keys(TemplateRegistry::all()))],
        ]);

        Venue::findOrFail($this->editingVenueId)->forceFill([
            'default_layout_key' => $data['default_layout_key'] ?: null,
        ])->save();

        $this->cancelVenueEdit();
        session()->flash('admin_status', __('admin.saved'));
    }

    public function toggleVenue(int $id): void
    {
        $this->authorizeManage('manage-places');
        $venue = Venue::findOrFail($id);
        $venue->forceFill(['is_active' => ! $venue->is_active])->save();
    }

    public function deleteVenue(int $id): void
    {
        $this->authorizeManage('manage-places');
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
        $venues = Venue::with('city.country')->withCount('events')
            ->when(trim($this->search) !== '', function ($q) {
                $term = $this->likeTerm();
                $q->where(fn ($w) => $w->where('name_ar', 'like', $term)->orWhere('name_en', 'like', $term));
            })
            ->when($this->country_id, fn ($q) => $q->whereHas('city', fn ($c) => $c->where('country_id', $this->country_id)))
            ->when($this->city_id, fn ($q) => $q->where('city_id', $this->city_id))
            ->orderBy('city_id')->orderBy('id')
            ->paginate(15);

        $options = $this->countryCityOptions();

        return view('livewire.admin.places', [
            'venues' => $venues,
            'countryOptions' => $options['countries'],
            'cityOptions' => $options['cities'],
            'templates' => collect(TemplateRegistry::all())
                ->map(fn ($t) => ['value' => $t->key, 'label' => __($t->nameKey)])
                ->values()->all(),
        ])->title(__('admin.places.title'));
    }
}

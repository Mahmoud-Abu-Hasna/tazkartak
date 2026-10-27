<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventSector;
use App\Models\Venue;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Events extends Component
{
    /** null = list, 0 = new, >0 = editing that event. */
    public ?int $editingId = null;

    // Event form
    public string $title_ar = '';
    public string $title_en = '';
    public ?int $event_category_id = null;
    public ?int $venue_id = null;
    public string $starts_at = '';
    public string $status = 'draft';
    public bool $is_featured = false;

    // New-sector form
    public array $newSector = ['code' => '', 'name_ar' => '', 'name_en' => '', 'color' => '#241442', 'base_price' => null, 'capacity' => 500];

    public function create(): void
    {
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $id): void
    {
        $e = Event::findOrFail($id);
        $this->editingId = $id;
        $this->title_ar = $e->title_ar;
        $this->title_en = $e->title_en;
        $this->event_category_id = $e->event_category_id;
        $this->venue_id = $e->venue_id;
        $this->starts_at = $e->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->status = $e->status;
        $this->is_featured = (bool) $e->is_featured;
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['title_ar', 'title_en', 'event_category_id', 'venue_id', 'starts_at', 'status', 'is_featured', 'newSector']);
        $this->status = 'draft';
        $this->newSector = ['code' => '', 'name_ar' => '', 'name_en' => '', 'color' => '#241442', 'base_price' => null, 'capacity' => 500];
    }

    public function save(): void
    {
        $data = $this->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'event_category_id' => ['required', 'exists:event_categories,id'],
            'venue_id' => ['required', 'exists:venues,id'],
            'starts_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        // Country follows the venue's city, keeping event ↔ venue ↔ country consistent.
        $venue = Venue::with('city')->findOrFail($this->venue_id);
        $countryId = $venue->city?->country_id;

        $payload = [
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'],
            'event_category_id' => $data['event_category_id'],
            'venue_id' => $data['venue_id'],
            'country_id' => $countryId,
            'starts_at' => $data['starts_at'],
            'status' => $data['status'],
            'is_featured' => $this->is_featured,
        ];

        if ($this->editingId) {
            Event::whereKey($this->editingId)->update($payload);
        } else {
            $payload['slug'] = Str::slug($data['title_en']).'-'.Str::lower(Str::random(4));
            $event = Event::create($payload);
            $this->editingId = $event->id; // stay on the event to add sectors
        }

        session()->flash('admin_status', __('admin.saved'));
    }

    public function addSector(): void
    {
        abort_unless($this->editingId, 403);

        $data = $this->validate([
            'newSector.code' => ['required', 'string', 'max:8', Rule::unique('event_sectors', 'code')->where('event_id', $this->editingId)],
            'newSector.name_ar' => ['required', 'string', 'max:255'],
            'newSector.name_en' => ['required', 'string', 'max:255'],
            'newSector.color' => ['required', 'string', 'max:9'],
            'newSector.base_price' => ['required', 'numeric', 'min:0'],
            'newSector.capacity' => ['required', 'integer', 'min:1'],
        ])['newSector'];

        $event = Event::with('country')->findOrFail($this->editingId);
        $exp = (int) ($event->country?->currency_exponent ?? 2);

        EventSector::create([
            'event_id' => $event->id,
            'code' => strtoupper($data['code']),
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'color' => $data['color'],
            'base_price_minor' => (int) round($data['base_price'] * (10 ** $exp)),
            'capacity' => (int) $data['capacity'],
            'sort_order' => (int) $event->sectors()->max('sort_order') + 1,
        ]);

        $this->relayoutSectors($event);
        $this->newSector = ['code' => '', 'name_ar' => '', 'name_en' => '', 'color' => '#241442', 'base_price' => null, 'capacity' => 500];
        session()->flash('admin_status', __('admin.saved'));
    }

    public function deleteSector(int $sectorId): void
    {
        $event = Event::findOrFail($this->editingId);
        $event->sectors()->whereKey($sectorId)->delete();
        $this->relayoutSectors($event);
        session()->flash('admin_status', __('admin.deleted'));
    }

    /** Re-flow the stadium-bowl geometry after the sector set changes. */
    protected function relayoutSectors(Event $event): void
    {
        $sectors = $event->sectors()->orderBy('sort_order')->get();
        $count = $sectors->count();
        $sectors->values()->each(fn ($s, $i) => $s->forceFill(['shape' => EventSector::bowlShape($i, $count)])->save());
    }

    public function render()
    {
        return view('livewire.admin.events', [
            'events' => Event::with(['category', 'venue.city', 'country'])->latest()->get(),
            'categories' => EventCategory::orderBy('sort_order')->get(),
            'venues' => Venue::with('city.country')->get(),
            'event' => $this->editingId ? Event::with('sectors')->find($this->editingId) : null,
        ])->title(__('admin.events.title'));
    }
}

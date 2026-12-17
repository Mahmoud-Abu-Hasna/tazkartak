<?php

namespace App\Livewire\Admin;

use App\Models\City;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Venue;
use App\Services\Escrow\EscrowService;
use App\Support\SeatMap\SeatMapResolver;
use App\Support\SeatMap\TemplateRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Events extends Component
{
    use WithPagination;
    use Concerns\RequiresPermission;

    protected string $permission = 'view-events';

    private const FILTER_PROPS = [
        'filterSearch', 'filterCountry', 'filterCity', 'filterVenue', 'filterCategory',
        'filterStatus', 'filterFeatured', 'filterDateFrom', 'filterDateTo',
    ];

    // List filters (distinct from the form's country_id/city_id/venue_id)
    public string $filterSearch = '';
    public ?int $filterCountry = null;
    public ?int $filterCity = null;
    public ?int $filterVenue = null;
    public ?int $filterCategory = null;
    public string $filterStatus = '';
    public string $filterFeatured = '';
    public string $filterDateFrom = '';
    public string $filterDateTo = '';

    /** null = list, 0 = new, >0 = editing that event. */
    public ?int $editingId = null;

    // Event form
    public string $title_ar = '';
    public string $title_en = '';
    public ?int $event_category_id = null; // saved leaf (subcategory select)
    public ?int $category_parent_id = null; // UI helper: top-level parent select
    public ?int $country_id = null; // UI helper only (cascade)
    public ?int $city_id = null;    // UI helper only (cascade)
    public ?int $venue_id = null;
    public string $starts_at = '';
    public string $status = 'draft';
    public bool $is_featured = false;
    public ?string $layout_key = null;

    /** Inline sector edit state (see startEditSector()). */
    public ?int $editingSectorId = null;
    public array $editSector = [];

    // New-sector form
    public array $newSector = ['code' => '', 'name_ar' => '', 'name_en' => '', 'color' => '#241442', 'base_price' => null, 'capacity' => 500];

    public function create(): void
    {
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $id): void
    {
        $e = Event::with(['venue.city', 'category'])->findOrFail($id);
        $this->editingId = $id;
        $this->city_id = $e->venue?->city_id;
        $this->country_id = $e->venue?->city?->country_id;
        $this->title_ar = $e->title_ar;
        $this->title_en = $e->title_en;
        $this->category_parent_id = $e->category?->parent_id ?? $e->event_category_id;
        $this->event_category_id = $e->event_category_id;
        $this->venue_id = $e->venue_id;
        $this->starts_at = $e->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->status = $e->status;
        $this->is_featured = (bool) $e->is_featured;
        $this->layout_key = $e->layout_key;
        $this->cancelEditSector();
    }

    /** Event awaiting the explicit "Cancel event" confirmation modal (null = closed). Server-set only. */
    #[Locked]
    public ?int $cancellingEventId = null;

    /**
     * A cancelled event still needs a (re-)run while any listing is sellable or any order is
     * unsettled (pending/paid/attended). Lets the admin finish a partially failed cancellation.
     */
    protected function hasOutstandingCancellation(Event $event): bool
    {
        return $event->listings()->whereIn('status', [Listing::STATUS_ACCEPTED, Listing::STATUS_PENDING])->exists()
            || Order::whereHas('items.listing', fn ($q) => $q->where('event_id', $event->id))
                ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_ATTENDED])
                ->exists();
    }

    /** Step 1: open the in-page confirmation modal. Nothing is changed yet. */
    public function confirmCancelEvent(int $id): void
    {
        $event = Event::findOrFail($id);

        if ($event->isCancelled() && ! $this->hasOutstandingCancellation($event)) {
            session()->flash('admin_error', __('admin.events.cancel_already'));

            return;
        }

        $this->cancellingEventId = $event->id;
    }

    public function dismissCancelEvent(): void
    {
        $this->cancellingEventId = null;
    }

    /**
     * Step 2 (after confirmation): cancel the event. cancelled_at is stamped FIRST so the storefront
     * closes immediately (no new purchases/listings), then listings are withdrawn and every order is
     * cleaned up via EscrowService (each order its own atomic, state-guarded transaction; both
     * handlers no-op unless applicable). A per-order failure is reported and the admin re-runs —
     * everything here is idempotent. Released/disputed orders are not auto-handled and are counted.
     */
    public function cancelEvent(EscrowService $escrow): void
    {
        $this->authorizeManage('manage-events');
        abort_unless($this->cancellingEventId, 403);

        $event = Event::findOrFail($this->cancellingEventId);
        $this->cancellingEventId = null;

        if ($event->isCancelled() && ! $this->hasOutstandingCancellation($event)) {
            session()->flash('admin_error', __('admin.events.cancel_already'));

            return;
        }

        $event->markCancelled();

        $refunded = $cancelledUnpaid = $withdrawn = $failed = $manualReleased = $manualDisputed = 0;

        $event->listings()
            ->whereIn('status', [Listing::STATUS_ACCEPTED, Listing::STATUS_PENDING])
            ->get()
            ->each(function (Listing $listing) use (&$withdrawn, &$failed) {
                try {
                    $listing->withdraw(); // re-reads status under lock
                    $withdrawn++;
                } catch (\Throwable $e) {
                    report($e);
                    $failed++;
                }
            });

        Order::whereHas('items.listing', fn ($q) => $q->where('event_id', $event->id))
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED, Order::STATUS_DISPUTED])
            ->get()
            ->each(function (Order $order) use ($escrow, &$refunded, &$cancelledUnpaid, &$failed, &$manualReleased, &$manualDisputed) {
                try {
                    // Both are state-guarded under lock: whichever applies acts, the other no-ops.
                    if ($escrow->refundForCancelledEvent($order)) {
                        $refunded++;
                    } elseif ($escrow->cancelUnpaidForCancelledEvent($order)) {
                        $cancelledUnpaid++;
                    } else {
                        $status = Order::whereKey($order->id)->value('status');
                        if ($status === Order::STATUS_RELEASED) {
                            $manualReleased++;
                        } elseif ($status === Order::STATUS_DISPUTED) {
                            $manualDisputed++;
                        }
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $failed++;
                }
            });

        $params = [
            'refunded' => $refunded, 'unpaid' => $cancelledUnpaid, 'listings' => $withdrawn,
            'released' => $manualReleased, 'disputed' => $manualDisputed, 'failed' => $failed,
        ];

        if ($failed > 0) {
            session()->flash('admin_error', __('admin.events.cancel_partial', $params));

            return;
        }

        session()->flash('admin_status', __('admin.events.cancel_done', $params));
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['title_ar', 'title_en', 'event_category_id', 'category_parent_id', 'country_id', 'city_id', 'venue_id', 'starts_at', 'status', 'is_featured', 'layout_key', 'editingSectorId', 'editSector', 'newSector']);
        $this->status = 'draft';
        $this->newSector = ['code' => '', 'name_ar' => '', 'name_en' => '', 'color' => '#241442', 'base_price' => null, 'capacity' => 500];
    }

    public function save(): void
    {
        $this->authorizeManage('manage-events');
        $data = $this->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255', 'regex:/^[\x20-\x7E]+$/'],
            'venue_id' => ['required', 'exists:venues,id'],
            'starts_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'layout_key' => ['nullable', Rule::in(array_keys(TemplateRegistry::all()))],
        ], [
            'title_en.regex' => __('admin.events.title_en_latin'),
        ]);

        // Resolve the category server-side: the persisted id is always a childless (leaf) category.
        $parent = $this->category_parent_id
            ? EventCategory::withCount('children')->find($this->category_parent_id)
            : null;

        if (! $parent || $parent->parent_id !== null) {
            $this->addError('category_parent_id', __('admin.events.category_required'));

            return;
        }

        if ($parent->children_count > 0) {
            $sub = $this->event_category_id
                ? EventCategory::where('parent_id', $parent->id)->find($this->event_category_id)
                : null;

            if (! $sub) {
                $this->addError('event_category_id', __('admin.events.subcategory_required'));

                return;
            }

            $leafId = $sub->id;
        } else {
            $leafId = $parent->id;
        }

        // Country follows the venue's city, keeping event ↔ venue ↔ country consistent.
        $venue = Venue::with('city')->findOrFail($this->venue_id);
        $countryId = $venue->city?->country_id;

        // Once listings exist (any status) their currency/VAT context is the event's country,
        // so the venue may not move the event to another country.
        if ($this->editingId) {
            $current = Event::with('venue.city')->findOrFail($this->editingId);
            $currentCountryId = $current->country_id ?? $current->venue?->city?->country_id;

            if ((int) $countryId !== (int) $currentCountryId && $current->listings()->exists()) {
                $this->addError('venue_id', __('admin.events.venue_country_locked'));

                return;
            }
        }

        $payload = [
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'],
            'event_category_id' => $leafId,
            'venue_id' => $data['venue_id'],
            'country_id' => $countryId,
            'starts_at' => $data['starts_at'],
            'status' => $data['status'],
            'is_featured' => $this->is_featured,
            'layout_key' => $data['layout_key'] ?: null,
        ];

        // Persisted layout before this write, to detect a template switch.
        $priorLayout = $this->editingId ? Event::whereKey($this->editingId)->value('layout_key') : null;

        if ($this->editingId) {
            Event::whereKey($this->editingId)->update($payload);
        } else {
            $payload['slug'] = Str::slug($data['title_en']).'-'.Str::lower(Str::random(4));
            $event = Event::create($payload);
            $this->editingId = $event->id; // stay on the event to add sectors
        }

        $event = Event::with('venue')->findOrFail($this->editingId);
        $effectiveKey = $event->effectiveLayoutKey(); // own layout_key, else venue default

        // Instantiate the template's slots when the layout was just set or switched, or when
        // a template event has no sectors yet (merge-by-code; preserves existing pricing).
        if ($this->layout_key && TemplateRegistry::has($this->layout_key)
            && ($this->layout_key !== $priorLayout || ! $event->sectors()->exists())) {
            $this->applyLayout();
        }

        // No template applies (own or venue default): give any shapeless sectors bowl
        // geometry so the map never falls back to a blank/template-less state.
        if (! $effectiveKey && $event->sectors()->whereNull('shape')->exists()) {
            $this->relayoutSectors($event);
        }

        session()->flash('admin_status', __('admin.saved'));
    }

    public function addSector(): void
    {
        $this->authorizeManage('manage-events');
        abort_unless($this->editingId, 403);

        // Codes are stored uppercase, so normalise before validating — otherwise "r1" passes the
        // unique rule against an existing "R1" and then hits the DB unique constraint (500).
        $this->newSector['code'] = strtoupper(trim((string) ($this->newSector['code'] ?? '')));

        $data = $this->validate([
            'newSector.code' => ['required', 'string', 'max:8', Rule::unique('event_sectors', 'code')->where('event_id', $this->editingId)],
            'newSector.name_ar' => ['required', 'string', 'max:255'],
            'newSector.name_en' => ['required', 'string', 'max:255'],
            'newSector.color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/'],
            'newSector.base_price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'newSector.capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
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
        $this->authorizeManage('manage-events');
        abort_unless($this->editingId, 403);

        $event = Event::findOrFail($this->editingId);
        $sector = $event->sectors()->whereKey($sectorId)->firstOrFail();

        // listings.event_sector_id is ON DELETE RESTRICT: any listing (any status) blocks deletion.
        if ($sector->listings()->exists()) {
            session()->flash('admin_error', __('admin.events.sector_delete_blocked'));

            return;
        }

        $sector->delete();
        $this->relayoutSectors($event);
        session()->flash('admin_status', __('admin.deleted'));
    }

    /**
     * Instantiate the selected layout template's slots into event_sectors (merge by code).
     * Price/capacity are only set when a row is created, so re-applying keeps admin pricing.
     */
    public function applyLayout(): void
    {
        $this->authorizeManage('manage-events');
        abort_unless($this->editingId, 403);

        $event = Event::findOrFail($this->editingId);
        $key = $this->layout_key;

        if (! $key || ! TemplateRegistry::has($key)) {
            return;
        }

        // Persist the layout so the public resolver picks the template even when
        // Apply is clicked before the event form itself is saved.
        if ($event->layout_key !== $key) {
            $event->update(['layout_key' => $key]);
        }

        DB::transaction(function () use ($event, $key) {
            foreach (TemplateRegistry::get($key)->slots as $i => $slot) {
                $sector = EventSector::firstOrNew(['event_id' => $event->id, 'code' => $slot['code']]);
                $sector->fill([
                    'name_ar' => __($slot['nameKey'], [], 'ar'),
                    'name_en' => __($slot['nameKey'], [], 'en'),
                    'color' => $slot['color'],
                    'sort_order' => $i,
                    'shape' => null,
                ]);
                // base_price_minor / capacity stay null on create; untouched on re-apply.
                $sector->save();
            }
        });

        session()->flash('admin_status', __('admin.events.layout_applied'));
    }

    /**
     * Inline sector edit. Frontend contract:
     *  - startEditSector($id) hydrates $editingSectorId + $editSector
     *    (keys: name_ar, name_en, color, base_price [major units|null], capacity [int|null]);
     *  - bind inputs to editSector.<key>; call saveSector($id); cancelEditSector() aborts.
     */
    public function startEditSector(int $id): void
    {
        abort_unless($this->editingId, 403);

        $event = Event::with('country')->findOrFail($this->editingId);
        $s = $event->sectors()->whereKey($id)->firstOrFail();
        $exp = (int) ($event->country?->currency_exponent ?? 2);

        $this->editingSectorId = $s->id;
        $this->editSector = [
            'name_ar' => $s->name_ar,
            'name_en' => $s->name_en,
            'color' => $s->color,
            'base_price' => $s->base_price_minor === null ? null : $s->base_price_minor / (10 ** $exp),
            'capacity' => $s->capacity,
        ];
    }

    public function cancelEditSector(): void
    {
        $this->reset(['editingSectorId', 'editSector']);
        $this->resetErrorBag();
    }

    public function saveSector(int $id): void
    {
        $this->authorizeManage('manage-events');
        abort_unless($this->editingId, 403);
        abort_unless($id === $this->editingSectorId, 422); // only the row being edited

        $data = $this->validate([
            'editSector.name_ar' => ['required', 'string', 'max:255'],
            'editSector.name_en' => ['required', 'string', 'max:255'],
            'editSector.color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/'],
            'editSector.base_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'editSector.capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ])['editSector'];

        $event = Event::with('country')->findOrFail($this->editingId);
        $sector = $event->sectors()->whereKey($id)->firstOrFail(); // must belong to this event
        $exp = (int) ($event->country?->currency_exponent ?? 2);

        $sector->update([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'color' => $data['color'],
            'base_price_minor' => ($data['base_price'] ?? null) === null || $data['base_price'] === ''
                ? null : (int) round($data['base_price'] * (10 ** $exp)),
            'capacity' => ($data['capacity'] ?? null) === null || $data['capacity'] === '' ? null : (int) $data['capacity'],
        ]);

        $this->cancelEditSector();
        session()->flash('admin_status', __('admin.saved'));
    }

    /** Re-flow the stadium-bowl geometry after the sector set changes. */
    protected function relayoutSectors(Event $event): void
    {
        // Template events (own layout_key OR inherited venue default) keep shape = null;
        // the template owns the geometry, so never overwrite it with bowl shapes.
        if ($event->effectiveLayoutKey()) {
            return;
        }

        $sectors = $event->sectors()->orderBy('sort_order')->get();
        $count = $sectors->count();
        $sectors->values()->each(fn ($s, $i) => $s->forceFill(['shape' => EventSector::bowlShape($i, $count)])->save());
    }

    public function updated($name): void
    {
        if (in_array($name, self::FILTER_PROPS, true)) {
            $this->resetPage();
        }
    }

    public function updatedFilterCountry(): void
    {
        $this->filterCity = null;
        $this->filterVenue = null;
        $this->resetPage();
    }

    public function updatedFilterCity(): void
    {
        $this->filterVenue = null;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTER_PROPS);
        $this->resetPage();
    }

    protected function filteredEvents()
    {
        $term = '%'.addcslashes(trim($this->filterSearch), '%_\\').'%';

        return Event::with(['category', 'venue.city', 'country'])
            ->when(trim($this->filterSearch) !== '', fn ($q) => $q->where(
                fn ($s) => $s->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term)
            ))
            ->when($this->filterCountry, fn ($q) => $q->where('country_id', $this->filterCountry))
            ->when($this->filterCity, fn ($q) => $q->whereHas('venue', fn ($v) => $v->where('city_id', $this->filterCity)))
            ->when($this->filterVenue, fn ($q) => $q->where('venue_id', $this->filterVenue))
            ->when($this->filterCategory, fn ($q) => $q->where('event_category_id', $this->filterCategory))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterFeatured === '1', fn ($q) => $q->where('is_featured', true))
            ->when($this->filterDateFrom !== '', fn ($q) => $q->whereDate('starts_at', '>=', $this->filterDateFrom))
            ->when($this->filterDateTo !== '', fn ($q) => $q->whereDate('starts_at', '<=', $this->filterDateTo))
            ->latest()
            ->paginate(20);
    }

    public function render()
    {
        $event = $this->editingId ? Event::with(['sectors', 'venue'])->find($this->editingId) : null;

        $events = $this->editingId !== null
            ? Event::whereRaw('1=0')->paginate(20)
            : $this->filteredEvents();

        // Of the cancelled events on this page, which still have unsettled work (partial failure →
        // re-run needed). Only cancelled rows are probed, so this is a handful of exists() checks.
        $outstandingCancellationIds = collect($events->items())
            ->filter(fn (Event $e) => $e->isCancelled() && $this->hasOutstandingCancellation($e))
            ->pluck('id')
            ->all();

        $categories = EventCategory::orderBy('sort_order')->get();

        return view('livewire.admin.events', [
            'events' => $events,
            'outstandingCancellationIds' => $outstandingCancellationIds,
            'categories' => $categories,
            'categoryOptions' => $categories->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all(),
            'parentCategoryOptions' => $categories->whereNull('parent_id')
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all(),
            'subcategoryOptions' => $categories->whereNotNull('parent_id')
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->parent_id])->values()->all(),
            'countries' => Country::orderBy('id')->get()
                ->map(fn ($c) => ['value' => $c->id, 'label' => trim(($c->flag ? $c->flag.' ' : '').($c->name ?: $c->code))])->all(),
            'cities' => City::all()->sortBy('name')
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->country_id])->values()->all(),
            'venues' => Venue::all()->sortBy('name')
                ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'parent' => $v->city_id])->values()->all(),
            'event' => $event,
            'venueLocked' => $event ? $event->listings()->exists() : false,
            'seatMap' => $event ? SeatMapResolver::resolve($event) : null,
            'sectorByCode' => $event ? $event->sectors->keyBy('code') : collect(),
        ])->title(__('admin.events.title'));
    }
}

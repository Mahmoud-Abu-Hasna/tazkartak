<?php

namespace App\Livewire\Event;

use App\Models\Event;
use App\Models\Listing;
use App\Services\Checkout\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    public Event $event;

    /** Selected sector code (shared source: event_sectors) or null for all. */
    #[Url]
    public ?string $sector = null;

    /** Minimum number of adjacent tickets wanted. */
    public int $minQty = 1;

    public bool $adjacentOnly = false;

    /** Max price per ticket in major units (user-facing); null = no cap. */
    public ?int $maxPrice = null;

    public function mount(string $slug): void
    {
        $this->event = Event::where('slug', $slug)
            ->published()
            ->with(['sectors', 'category', 'venue.city', 'country'])
            ->firstOrFail();
    }

    /** Select a sector from the map or filter; toggling the same one clears it. */
    public function selectSector(?string $code): void
    {
        $this->sector = ($code && $this->sector !== $code) ? $code : null;
    }

    public function resetFilters(): void
    {
        $this->reset(['sector', 'minQty', 'adjacentOnly', 'maxPrice']);
        $this->minQty = 1;
    }

    public function render()
    {
        $sectors = $this->event->sectors; // single source of sector codes
        $sectorByCode = $sectors->keyBy('code');

        $query = $this->event->listings()
            ->where('status', Listing::STATUS_ACCEPTED)
            ->with('sector')
            ->when($this->sector, fn ($q) => $q->whereHas('sector', fn ($s) => $s->where('code', $this->sector)))
            ->when($this->minQty > 1, fn ($q) => $q->where('quantity', '>=', $this->minQty))
            ->when($this->adjacentOnly, fn ($q) => $q->where('is_adjacent', true))
            ->when($this->maxPrice, fn ($q) => $q->where('price_minor', '<=', (int) round($this->maxPrice * (10 ** (int) ($this->event->country?->currency_exponent ?? 2)))))
            ->orderBy('price_minor');

        $listings = $query->get();
        $vatBps = (int) ($this->event->country?->vat_bps ?? 0);

        return view('livewire.event.show', [
            'sectors' => $sectors,
            'sectorByCode' => $sectorByCode,
            'resolved' => $this->event->resolvedSeatMap(),
            'listings' => $listings,
            // Cheapest shown listing → "best offer" badge (no invented urgency).
            'cheapestId' => $listings->first()?->id,
            // Honest all-in total per listing (ticket subtotal + service fee + VAT),
            // identical to what OrderService charges at checkout. Keyed by listing id.
            'totalsByListing' => $listings->mapWithKeys(fn (Listing $l) => [
                $l->id => OrderService::priceBreakdown((int) $l->price_minor, (int) $l->quantity, $vatBps)['total'],
            ]),
            'priceFrom' => $this->event->priceFrom(),
            // availability counts per sector code — same codes everywhere
            'countsByCode' => $this->event->listings()
                ->where('status', Listing::STATUS_ACCEPTED)
                ->with('sector')
                ->get()
                ->groupBy(fn ($l) => $l->sector?->code)
                ->map->count(),
        ])->title($this->event->matchTitle.' — '.__('layout.brand'))
            ->layoutData(['description' => $this->seoDescription()]);
    }

    protected function seoDescription(): string
    {
        $venue = $this->event->venue;
        $city = $venue?->city?->name;

        if (! $venue || ! $city || ! $this->event->starts_at) {
            return __('seo.event_short', ['name' => $this->event->matchTitle]);
        }

        return __('seo.event', [
            'name' => $this->event->matchTitle,
            'venue' => $venue->name,
            'city' => $city,
            'date' => $this->event->starts_at->locale(app()->getLocale())->translatedFormat('j F Y'),
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Listing;
use App\Services\CountryContext;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Category extends Component
{
    public EventCategory $category;

    /** Date window for the main grid: all | week | month | past. */
    #[Url]
    public string $date = 'all';

    /** Sort for upcoming results: soonest | popular | cheapest. */
    #[Url]
    public string $sort = 'soonest';

    /** Team/club filter (stored as the English name — a stable key). */
    #[Url]
    public ?string $club = null;

    /** City filter (id within the active country). */
    #[Url]
    public ?int $city = null;

    /** Price band: all | value | mid | premium. */
    #[Url]
    public string $band = 'all';

    // Quick-filter chips.
    #[Url]
    public bool $derby = false;

    #[Url]
    public bool $instant = false;

    #[Url]
    public bool $adjacent = false;

    #[Url]
    public bool $discount = false;

    public function mount(string $slug): void
    {
        $this->category = EventCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();
    }

    public function setDate(string $date): void
    {
        $this->date = in_array($date, ['all', 'week', 'month', 'past'], true) ? $date : 'all';
    }

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['soonest', 'popular', 'cheapest'], true) ? $sort : 'soonest';
    }

    public function toggleChip(string $chip): void
    {
        if (in_array($chip, ['derby', 'instant', 'adjacent', 'discount'], true)) {
            $this->{$chip} = ! $this->{$chip};
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['date', 'sort', 'club', 'city', 'band', 'derby', 'instant', 'adjacent', 'discount']);
    }

    /** True when any filter beyond the defaults is active (drives the chips + "clear"). */
    public function hasActiveFilters(): bool
    {
        return $this->date !== 'all' || $this->sort !== 'soonest' || $this->club || $this->city
            || $this->band !== 'all' || $this->derby || $this->instant || $this->adjacent || $this->discount;
    }

    /**
     * Price-band bounds in minor units of the ACTIVE country's currency, or [null, null] for "all".
     * Thresholds are 200 / 500 major units scaled by the currency exponent (never assume 2 decimals).
     */
    protected function bandRange(): array
    {
        $exp = (int) (app(CountryContext::class)->current()?->currency_exponent ?? 2);
        $scale = 10 ** $exp;
        $low = 200 * $scale;
        $high = 500 * $scale;

        return match ($this->band) {
            'value' => [null, $low],
            'mid' => [$low + 1, $high],
            'premium' => [$high + 1, null],
            default => [null, null],
        };
    }

    /** Apply the cross-cutting filters (club / city / price band / chips). */
    protected function applyFilters(Builder $q): Builder
    {
        [$min, $max] = $this->bandRange();

        return $q
            ->when($this->club, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('team_a_en', $this->club)->orWhere('team_b_en', $this->club)))
            ->when($this->city, fn (Builder $q) => $q->whereHas('venue', fn (Builder $v) => $v->where('city_id', $this->city)))
            ->when($this->derby, fn (Builder $q) => $q->where('is_derby', true))
            ->when($this->instant, fn (Builder $q) => $q->whereHas('listings', fn (Builder $l) => $l->where('status', Listing::STATUS_ACCEPTED)))
            ->when($this->adjacent, fn (Builder $q) => $q->whereHas('listings', fn (Builder $l) => $l
                ->where('status', Listing::STATUS_ACCEPTED)->where('is_adjacent', true)))
            ->when($this->discount, fn (Builder $q) => $q->whereHas('listings', fn (Builder $l) => $l
                ->where('status', Listing::STATUS_ACCEPTED)
                ->whereRaw('price_minor <= (select base_price_minor * 0.8 from event_sectors where event_sectors.id = listings.event_sector_id)')))
            ->when($this->band !== 'all', fn (Builder $q) => $q->whereHas('listings', fn (Builder $l) => $l
                ->where('status', Listing::STATUS_ACCEPTED)
                ->when($min !== null, fn (Builder $l) => $l->where('price_minor', '>=', $min))
                ->when($max !== null, fn (Builder $l) => $l->where('price_minor', '<=', $max))));
    }

    public function render(CountryContext $context)
    {
        $locale = app()->getLocale();

        // Resolve the active branch once per render (one children query) and reuse it below.
        $branchIds = $this->category->branchCategoryIds();

        $base = fn () => $context->visibleEvents()
            ->with(['category', 'venue.city', 'country'])
            ->withMin(['listings as min_price_minor' => fn ($q) => $q->where('status', Listing::STATUS_ACCEPTED)], 'price_minor')
            ->whereIn('event_category_id', $branchIds)
            ->reorder();

        // Main grid.
        $events = $this->applyFilters($base());

        if ($this->date === 'past') {
            $events->past()->reorder()->orderByDesc('starts_at');
        } else {
            $events->upcoming();
            if ($this->date === 'week') {
                $events->where('starts_at', '<=', now()->addDays(7));
            } elseif ($this->date === 'month') {
                $events->where('starts_at', '<=', now()->endOfMonth());
            }
            match ($this->sort) {
                'cheapest' => $events->reorder()->orderByRaw('min_price_minor is null')->orderBy('min_price_minor'),
                'popular' => $events->reorder()->orderByDesc('is_featured')->orderBy('starts_at'),
                default => $events->reorder()->orderBy('starts_at'),
            };
        }

        // Recent past matches (score section) — hidden while the grid itself shows past.
        $past = $this->date === 'past'
            ? collect()
            : $this->applyFilters($base())->past()->reorder()->orderByDesc('starts_at')->limit(6)->get();

        // Club options from this category's team events.
        $clubs = Event::whereIn('event_category_id', $branchIds)
            ->where('country_id', $context->current()?->id)
            ->published()
            ->whereNotNull('team_a_en')
            ->get(['team_a_ar', 'team_a_en', 'team_b_ar', 'team_b_en'])
            ->flatMap(fn (Event $e) => [
                ['en' => $e->team_a_en, 'label' => $locale === 'ar' ? $e->team_a_ar : $e->team_a_en],
                ['en' => $e->team_b_en, 'label' => $locale === 'ar' ? $e->team_b_ar : $e->team_b_en],
            ])
            ->unique('en')->sortBy('label')->values();

        $cities = $context->current()?->cities()->orderBy('name_en')->get() ?? collect();

        // Subcategory drill-down chips: resolve the family's parent, then its active children (one query).
        $chipParent = $this->category->isSubcategory()
            ? EventCategory::where('is_active', true)->find($this->category->parent_id)
            : $this->category;
        $chipChildren = $chipParent
            ? $chipParent->children()->where('is_active', true)->get()
            : collect();

        return view('livewire.category', [
            'chipParent' => $chipChildren->isNotEmpty() ? $chipParent : null,
            'chipChildren' => $chipChildren,
            'country' => $context->current(),
            'events' => $events->get(),
            'past' => $past,
            'clubs' => $clubs,
            'clubOptions' => $clubs->map(fn ($c) => ['value' => $c['en'], 'label' => $c['label']])->values()->all(),
            'cities' => $cities,
            'cityOptions' => $cities->map(fn ($ci) => ['value' => $ci->id, 'label' => $ci->name])->values()->all(),
            'total' => (clone $base())->upcoming()->count(),
        ])->title($this->category->name.' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.category', ['name' => $this->category->name])]);
    }
}

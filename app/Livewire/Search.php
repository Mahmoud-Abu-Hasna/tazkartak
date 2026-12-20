<?php

namespace App\Livewire;

use App\Models\EventCategory;
use App\Models\Listing;
use App\Services\CountryContext;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Search extends Component
{
    #[Url(as: 'q')]
    public string $q = '';

    #[Url]
    public ?int $city = null;

    /** Category slug filter. */
    #[Url]
    public ?string $cat = null;

    /** soonest | popular | cheapest */
    #[Url]
    public string $sort = 'soonest';

    /** Only events that have tickets on sale right now. */
    #[Url]
    public bool $available = false;

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['soonest', 'popular', 'cheapest'], true) ? $sort : 'soonest';
    }

    public function resetFilters(): void
    {
        $this->reset(['city', 'cat', 'sort', 'available']);
    }

    public function hasActiveFilters(): bool
    {
        return $this->city || $this->cat || $this->available || $this->sort !== 'soonest';
    }

    public function render(CountryContext $context)
    {
        $term = trim($this->q);
        $results = collect();

        if ($term !== '') {
            // ?cat matches the parent slug OR its children; a subcategory slug matches just itself.
            // An unresolvable slug yields no ids => no results (same as the old whereHas).
            $catIds = $this->cat
                ? (EventCategory::where('slug', $this->cat)->where('is_active', true)->first()?->branchCategoryIds() ?? [])
                : null;

            $query = $context->visibleEvents()
                ->with(['category', 'venue.city', 'country'])
                ->withMin(['listings as min_price_minor' => fn ($q) => $q->where('status', Listing::STATUS_ACCEPTED)], 'price_minor')
                ->withCount(['listings as offers_count' => fn ($q) => $q->where('status', Listing::STATUS_ACCEPTED)])
                ->reorder()
                ->upcoming() // a ticket search only surfaces events you can still attend
                ->where(function (Builder $q) use ($term) {
                    $like = '%'.$term.'%';
                    $q->where('title_ar', 'like', $like)
                        ->orWhere('title_en', 'like', $like)
                        ->orWhere('team_a_ar', 'like', $like)
                        ->orWhere('team_a_en', 'like', $like)
                        ->orWhere('team_b_ar', 'like', $like)
                        ->orWhere('team_b_en', 'like', $like)
                        ->orWhereHas('venue', fn (Builder $v) => $v
                            ->where('name_ar', 'like', $like)
                            ->orWhere('name_en', 'like', $like)
                            ->orWhereHas('city', fn (Builder $c) => $c
                                ->where('name_ar', 'like', $like)
                                ->orWhere('name_en', 'like', $like)));
                })
                ->when($this->city, fn (Builder $q) => $q->whereHas('venue', fn (Builder $v) => $v->where('city_id', $this->city)))
                ->when($catIds !== null, fn (Builder $q) => $q->whereIn('event_category_id', $catIds))
                ->when($this->available, fn (Builder $q) => $q->whereHas('listings', fn (Builder $l) => $l->where('status', Listing::STATUS_ACCEPTED)));

            match ($this->sort) {
                'cheapest' => $query->orderByRaw('min_price_minor is null')->orderBy('min_price_minor'),
                'popular' => $query->orderByDesc('is_featured')->orderBy('starts_at'),
                default => $query->orderByDesc('is_featured')->orderBy('starts_at'),
            };

            $results = $query->get();
        }

        $categories = EventCategory::where('is_active', true)->orderBy('sort_order')->get();
        $cities = $context->current()?->cities()->orderBy('name_en')->get() ?? collect();

        return view('livewire.search', [
            'term' => $term,
            'results' => $results,
            'categories' => $categories,
            'cities' => $cities,
            'cityOptions' => $cities->map(fn ($ci) => ['value' => $ci->id, 'label' => $ci->name])->values()->all(),
            'categoryOptions' => $categories->map(fn ($c) => ['value' => $c->slug, 'label' => $c->name])->values()->all(),
            'popular' => $context->visibleEvents()->upcoming()->limit(5)->pluck(app()->getLocale() === 'ar' ? 'title_ar' : 'title_en'),
        ])->title(__('browse.search.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.search')]);
    }
}

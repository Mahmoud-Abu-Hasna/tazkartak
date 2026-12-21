<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\EventCategory;
use App\Services\CountryContext;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Home extends Component
{
    public function render(CountryContext $context)
    {
        $with = ['category', 'venue.city', 'country'];

        // Featured carousel feeds the hero (0), the spotlight card (1) and the
        // top-selling grid (2..5). All country/city-scoped via CountryContext.
        $featured = (clone $context->visibleEvents())
            ->with($with)
            ->where('is_featured', true)
            ->upcoming()
            ->reorder()->orderBy('starts_at')
            ->limit(6)
            ->get();

        // Backfill pool: soonest upcoming (country/city-scoped) events, used to top up
        // any section that runs short so the home never shows empty slots when the
        // active country or city has sparse data. Deduped across sections via $used.
        $pool = (clone $context->visibleEvents())
            ->with($with)
            ->upcoming()
            ->reorder()->orderBy('starts_at')
            ->limit(16)
            ->get();

        $used = collect();
        $fill = function ($current, int $target) use ($pool, &$used) {
            $current = collect($current)->values();
            $used = $used->merge($current->pluck('id'));

            if ($current->count() < $target) {
                $extra = $pool->reject(fn ($e) => $used->contains($e->id))
                    ->take($target - $current->count())->values();
                $used = $used->merge($extra->pluck('id'));
                $current = $current->concat($extra)->values();
            }

            return $current;
        };

        // Hero + its spotlight companion; fall back to the pool so the hero's side
        // slot is never left blank when there are fewer than two featured events.
        $heroPair = $fill($featured->take(2), 2);
        $hero = $heroPair->get(0);
        $spotlight = $heroPair->get(1);

        // Top-selling grid: featured remainder, backfilled to four from the pool.
        $topSelling = $fill($featured->slice(2, 4), 4);

        // "Sports" = the sports parent OR any of its subcategories (resolved once).
        $sportsIds = EventCategory::topLevel()->where('slug', 'sports')->first()?->branchCategoryIds() ?? [];

        // League versus rows: upcoming sports fixtures that have both teams.
        $league = (clone $context->visibleEvents())
            ->with($with)
            ->upcoming()
            ->whereIn('event_category_id', $sportsIds)
            ->whereNotNull('team_a_en')->whereNotNull('team_b_en')
            ->reorder()->orderBy('starts_at')
            ->limit(4)
            ->get();

        // "Near you": soonest upcoming non-featured, non-sports experiences,
        // backfilled to three from the pool (minus events already shown above).
        $local = (clone $context->visibleEvents())
            ->with($with)
            ->upcoming()
            ->where('is_featured', false)
            ->whereNotIn('event_category_id', $sportsIds)
            ->reorder()->orderBy('starts_at')
            ->limit(3)
            ->get();
        $local = $fill($local, 3);

        // Per-category upcoming counts for the quick-bar.
        $rawCounts = (clone $context->visibleEvents())
            ->upcoming()
            ->reorder()
            ->selectRaw('event_category_id, count(*) as c')
            ->groupBy('event_category_id')
            ->pluck('c', 'event_category_id');

        // Quick-bar lists top-level categories only; fold child counts into their parent.
        $categories = EventCategory::topLevel()->where('is_active', true)->orderBy('sort_order')->with(['children' => fn ($q) => $q->where('is_active', true)])->get();
        $counts = $categories->mapWithKeys(fn (EventCategory $c) => [
            $c->id => collect($c->branchCategoryIds())->sum(fn ($id) => (int) ($rawCounts[$id] ?? 0)),
        ]);

        $cities = $context->current()?->cities()->orderBy('name_en')->get() ?? collect();

        $cityOptions = collect([['value' => route('city.switch'), 'label' => __('browse.home.dock_all_cities')]])
            ->concat($cities->map(fn ($city) => ['value' => route('city.switch', $city->id), 'label' => $city->name]))
            ->values()->all();

        $categoryOptions = collect([['value' => route('search'), 'label' => __('browse.home.dock_all_categories')]])
            ->concat($categories->map(fn ($category) => ['value' => route('category', $category->slug), 'label' => $category->name]))
            ->values()->all();

        return view('livewire.home', [
            'country' => $context->current(),
            'cities' => $cities,
            'cityId' => $context->cityId(),
            'categories' => $categories,
            'cityOptions' => $cityOptions,
            'categoryOptions' => $categoryOptions,
            'selectedCityUrl' => $context->cityId() ? route('city.switch', $context->cityId()) : route('city.switch'),
            'categoryCounts' => $counts,
            'hero' => $hero,
            'spotlight' => $spotlight,
            'topSelling' => $topSelling,
            'league' => $league,
            'local' => $local,
        ])->title(__('layout.brand'))
            ->layoutData(['description' => __('seo.home')]);
    }
}

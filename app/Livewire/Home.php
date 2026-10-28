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

        $hero = $featured->get(0);
        $spotlight = $featured->get(1);
        $topSelling = $featured->slice(2, 4)->values();

        // League versus rows: upcoming sports fixtures that have both teams.
        $league = (clone $context->visibleEvents())
            ->with($with)
            ->upcoming()
            ->whereHas('category', fn (Builder $c) => $c->where('slug', 'sports'))
            ->whereNotNull('team_a_en')->whereNotNull('team_b_en')
            ->reorder()->orderBy('starts_at')
            ->limit(4)
            ->get();

        // "Near you": soonest upcoming non-featured, non-sports experiences.
        $local = (clone $context->visibleEvents())
            ->with($with)
            ->upcoming()
            ->where('is_featured', false)
            ->whereHas('category', fn (Builder $c) => $c->where('slug', '!=', 'sports'))
            ->reorder()->orderBy('starts_at')
            ->limit(3)
            ->get();

        // Per-category upcoming counts for the quick-bar.
        $counts = (clone $context->visibleEvents())
            ->upcoming()
            ->reorder()
            ->selectRaw('event_category_id, count(*) as c')
            ->groupBy('event_category_id')
            ->pluck('c', 'event_category_id');

        return view('livewire.home', [
            'country' => $context->current(),
            'cities' => $context->current()?->cities()->orderBy('name_en')->get() ?? collect(),
            'cityId' => $context->cityId(),
            'categories' => EventCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'categoryCounts' => $counts,
            'paymentMethods' => $context->paymentMethods(),
            'hero' => $hero,
            'spotlight' => $spotlight,
            'topSelling' => $topSelling,
            'league' => $league,
            'local' => $local,
        ])->title(__('layout.brand'));
    }
}

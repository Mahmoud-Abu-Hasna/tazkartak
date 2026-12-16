<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\City;
use App\Models\Country;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;

/**
 * Shared search / country-city-venue / date-range filter state for admin lists.
 */
trait WithLocationFilters
{
    use WithPagination;
    use RequiresPermission;

    public string $search = '';
    public ?int $country_id = null;
    public ?int $city_id = null;
    public ?int $venue_id = null;
    public string $dateFrom = '';
    public string $dateTo = '';

    /** Names of every filter property that should reset pagination when changed. */
    protected function filterProps(): array
    {
        return ['search', 'country_id', 'city_id', 'venue_id', 'dateFrom', 'dateTo'];
    }

    public function updated($name): void
    {
        if (in_array($name, $this->filterProps(), true)) {
            $this->resetPage();
        }
    }

    public function updatedCountryId(): void
    {
        $this->city_id = null;
        $this->venue_id = null;
        $this->resetPage();
    }

    public function updatedCityId(): void
    {
        $this->venue_id = null;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset($this->filterProps());
        $this->resetPage();
    }

    /** @return array{countries: array, cities: array} */
    protected function countryCityOptions(): array
    {
        return [
            'countries' => Country::orderBy('id')->get()
                ->map(fn ($c) => ['value' => $c->id, 'label' => trim(($c->flag ? $c->flag.' ' : '').($c->name ?: $c->code))])->all(),
            'cities' => City::all()->sortBy('name')
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->country_id])->values()->all(),
        ];
    }

    /** @return array{countries: array, cities: array, venues: array} */
    protected function locationOptions(): array
    {
        return $this->countryCityOptions() + [
            'venues' => Venue::all()->sortBy('name')
                ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'parent' => $v->city_id])->values()->all(),
        ];
    }

    /** Escape LIKE wildcards in user input. */
    protected function likeTerm(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    /** Apply country/city/venue filters through the relation path that reaches the Event. */
    protected function applyLocationFilters(Builder $query, string $eventPath): Builder
    {
        return $query
            ->when($this->country_id, fn ($q) => $q->whereHas($eventPath, fn ($e) => $e->where('country_id', $this->country_id)))
            ->when($this->city_id, fn ($q) => $q->whereHas($eventPath.'.venue', fn ($v) => $v->where('city_id', $this->city_id)))
            ->when($this->venue_id, fn ($q) => $q->whereHas($eventPath, fn ($e) => $e->where('venue_id', $this->venue_id)));
    }

    protected function applyDateFilters(Builder $query): Builder
    {
        return $query
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo));
    }
}

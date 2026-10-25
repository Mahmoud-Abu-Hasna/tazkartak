<?php

namespace App\Livewire;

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

    public function render(CountryContext $context)
    {
        $term = trim($this->q);
        $results = collect();

        if ($term !== '') {
            $results = $context->visibleEvents()
                ->with(['category', 'venue.city', 'country'])
                ->reorder()
                ->orderByDesc('is_featured')
                ->orderBy('starts_at')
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
                ->get();
        }

        return view('livewire.search', [
            'term' => $term,
            'results' => $results,
            'popular' => $context->visibleEvents()->upcoming()->limit(5)->pluck(app()->getLocale() === 'ar' ? 'title_ar' : 'title_en'),
        ])->title(__('browse.search.title').' — '.__('layout.brand'));
    }
}

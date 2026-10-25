<?php

namespace App\Livewire;

use App\Models\EventCategory;
use App\Services\CountryContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Home extends Component
{
    public function render(CountryContext $context)
    {
        $featured = (clone $context->visibleEvents())
            ->with(['category', 'venue.city', 'country'])
            ->where('is_featured', true)
            ->upcoming()
            ->limit(8)
            ->get();

        $upcoming = (clone $context->visibleEvents())
            ->with(['category', 'venue.city', 'country'])
            ->upcoming()
            ->limit(12)
            ->get();

        return view('livewire.home', [
            'country' => $context->current(),
            'featured' => $featured,
            'upcoming' => $upcoming,
            'categories' => EventCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ])->title(__('layout.brand'));
    }
}

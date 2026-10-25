<?php

namespace App\Livewire;

use App\Models\EventCategory;
use App\Services\CountryContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Category extends Component
{
    public EventCategory $category;

    /** all | upcoming | past */
    #[Url]
    public string $filter = 'all';

    public function mount(string $slug): void
    {
        $this->category = EventCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'upcoming', 'past'], true) ? $filter : 'all';
    }

    public function render(CountryContext $context)
    {
        $query = $context->visibleEvents()
            ->with(['category', 'venue.city', 'country'])
            ->where('event_category_id', $this->category->id);

        if ($this->filter === 'upcoming') {
            $query->upcoming();
        } elseif ($this->filter === 'past') {
            $query->past()->reorder()->orderByDesc('starts_at');
        }

        return view('livewire.category', [
            'country' => $context->current(),
            'events' => $query->get(),
        ])->title($this->category->name.' — '.__('layout.brand'));
    }
}

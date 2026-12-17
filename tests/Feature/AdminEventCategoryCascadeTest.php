<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminEventCategoryCascadeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    protected function fill(string $title)
    {
        return Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('create')
            ->set('title_ar', 'فعالية')
            ->set('title_en', $title)
            ->set('venue_id', Venue::first()->id)
            ->set('starts_at', now()->addWeek()->format('Y-m-d\TH:i'))
            ->set('status', 'published');
    }

    public function test_create_via_cascade_persists_subcategory(): void
    {
        $parent = EventCategory::topLevel()->has('children')->firstOrFail();
        $sub = $parent->children()->firstOrFail();

        $this->fill('Cascade Ok')
            ->set('category_parent_id', $parent->id)
            ->set('event_category_id', $sub->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($sub->id, (int) Event::where('title_en', 'Cascade Ok')->value('event_category_id'));
    }

    public function test_parent_with_children_is_rejected(): void
    {
        $parent = EventCategory::topLevel()->has('children')->firstOrFail();

        $this->fill('Cascade Bad')
            ->set('category_parent_id', $parent->id)
            ->set('event_category_id', $parent->id)
            ->call('save')
            ->assertHasErrors('event_category_id');

        $this->fill('Cascade Bad Null')
            ->set('category_parent_id', $parent->id)
            ->call('save')
            ->assertHasErrors('event_category_id');

        // A subcategory of another parent is also rejected.
        $other = EventCategory::topLevel()->has('children')->where('id', '!=', $parent->id)->firstOrFail();
        $this->fill('Cascade Wrong Parent')
            ->set('category_parent_id', $parent->id)
            ->set('event_category_id', $other->children()->firstOrFail()->id)
            ->call('save')
            ->assertHasErrors('event_category_id');

        $this->assertSame(0, Event::where('title_en', 'like', 'Cascade%')->count());
    }

    public function test_missing_or_non_top_level_parent_is_rejected(): void
    {
        $sub = EventCategory::subcategories()->firstOrFail();

        $this->fill('Cascade NoParent')->call('save')->assertHasErrors('category_parent_id');
        $this->fill('Cascade SubAsParent')->set('category_parent_id', $sub->id)->call('save')
            ->assertHasErrors('category_parent_id');

        $this->assertSame(0, Event::where('title_en', 'like', 'Cascade%')->count());
    }

    public function test_childless_top_level_category_is_assignable(): void
    {
        $solo = EventCategory::create(['slug' => 'solo', 'name_ar' => 'منفرد', 'name_en' => 'Solo', 'sort_order' => 99]);

        $this->fill('Cascade Solo')
            ->set('category_parent_id', $solo->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($solo->id, (int) Event::where('title_en', 'Cascade Solo')->value('event_category_id'));
    }

    public function test_edit_preselects_parent_and_subcategory(): void
    {
        $sub = EventCategory::subcategories()->firstOrFail();
        $event = Event::first();
        $event->update(['event_category_id' => $sub->id]);

        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('edit', $event->id)
            ->assertSet('category_parent_id', $sub->parent_id)
            ->assertSet('event_category_id', $sub->id);
    }
}

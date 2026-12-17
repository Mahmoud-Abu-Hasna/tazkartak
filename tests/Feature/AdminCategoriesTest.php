<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** P3.2: admin categories screen — CRUD, strict 2-level hierarchy, delete guards, RBAC. */
class AdminCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function adminWith(array $permissions): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->givePermissionTo($permissions);

        return $u;
    }

    protected function manager(): User
    {
        return $this->adminWith(['view-categories', 'manage-categories']);
    }

    protected function cat(string $slug, ?int $parentId = null): EventCategory
    {
        return EventCategory::create([
            'slug' => $slug, 'name_ar' => 'ع '.$slug, 'name_en' => 'N '.$slug,
            'parent_id' => $parentId, 'is_active' => true, 'sort_order' => 0,
        ]);
    }

    protected function fill($c, string $slug, ?int $parentId = null)
    {
        return $c->set('form_slug', $slug)->set('form_name_ar', 'اسم')->set('form_name_en', 'Name')
            ->set('form_icon', 'star')->set('form_parent_id', $parentId)
            ->set('form_is_active', true)->set('form_sort_order', 3);
    }

    public function test_route_renders_for_viewer(): void
    {
        $this->actingAs($this->adminWith(['view-categories']))->get(route('admin.categories'))->assertOk();
    }

    public function test_create_top_level_category(): void
    {
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('create');
        $this->fill($c, 'new-top')->call('store')->assertHasNoErrors();

        $cat = EventCategory::where('slug', 'new-top')->firstOrFail();
        $this->assertNull($cat->parent_id);
        $this->assertSame('star', $cat->icon);
        $this->assertSame(3, $cat->sort_order);
    }

    public function test_create_subcategory_under_top_level(): void
    {
        $top = $this->cat('top-a');
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('create');
        $this->fill($c, 'sub-a', $top->id)->call('store')->assertHasNoErrors();

        $this->assertSame($top->id, EventCategory::where('slug', 'sub-a')->firstOrFail()->parent_id);
    }

    public function test_edit_updates_and_allows_own_slug(): void
    {
        $cat = $this->cat('edit-me');
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('edit', $cat->id);
        $c->assertSet('form_slug', 'edit-me')->set('form_name_en', 'Renamed')->call('store')->assertHasNoErrors();

        $this->assertSame('Renamed', $cat->fresh()->name_en);
    }

    public function test_slug_validation(): void
    {
        $this->cat('taken');
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('create');
        $this->fill($c, 'taken')->call('store')->assertHasErrors('form_slug');
        $this->fill($c, 'Bad Slug!')->call('store')->assertHasErrors('form_slug');
    }

    public function test_toggle_active(): void
    {
        $cat = $this->cat('tog');
        Livewire::actingAs($this->manager())->test(Categories::class)->call('toggleActive', $cat->id);
        $this->assertFalse($cat->fresh()->is_active);
    }

    public function test_parent_must_be_top_level(): void
    {
        $top = $this->cat('t1');
        $sub = $this->cat('s1', $top->id);
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('create');
        $this->fill($c, 'grandchild', $sub->id)->call('store')->assertHasErrors('form_parent_id');

        $this->assertDatabaseMissing('event_categories', ['slug' => 'grandchild']);
    }

    public function test_self_parent_rejected(): void
    {
        $cat = $this->cat('selfy');
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('edit', $cat->id);
        $c->set('form_parent_id', $cat->id)->call('store')->assertHasErrors('form_parent_id');

        $this->assertNull($cat->fresh()->parent_id);
    }

    public function test_category_with_children_cannot_become_subcategory(): void
    {
        $a = $this->cat('pa');
        $this->cat('pa-child', $a->id);
        $b = $this->cat('pb');
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('edit', $a->id);
        $c->set('form_parent_id', $b->id)->call('store')->assertHasErrors('form_parent_id');

        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_parent_options_are_top_level_excluding_self(): void
    {
        $top = $this->cat('opt-top');
        $sub = $this->cat('opt-sub', $top->id);
        $c = Livewire::actingAs($this->manager())->test(Categories::class)->call('edit', $top->id);
        $ids = $c->viewData('parentOptions')->pluck('id');

        $this->assertFalse($ids->contains($top->id));
        $this->assertFalse($ids->contains($sub->id));
    }

    public function test_delete_leaf_allowed(): void
    {
        $cat = $this->cat('leaf');
        Livewire::actingAs($this->manager())->test(Categories::class)->call('delete', $cat->id);

        $this->assertDatabaseMissing('event_categories', ['id' => $cat->id]);
    }

    public function test_delete_blocked_with_children(): void
    {
        $top = $this->cat('has-kids');
        $this->cat('kid', $top->id);
        Livewire::actingAs($this->manager())->test(Categories::class)->call('delete', $top->id)
            ->assertSee(__('admin.categories.has_children'));

        $this->assertDatabaseHas('event_categories', ['id' => $top->id]);
    }

    public function test_delete_blocked_with_events(): void
    {
        $cat = $this->cat('has-events');
        $event = Event::firstOrFail();
        $event->update(['event_category_id' => $cat->id]);

        Livewire::actingAs($this->manager())->test(Categories::class)->call('delete', $cat->id)
            ->assertSee(__('admin.categories.has_events'));

        $this->assertDatabaseHas('event_categories', ['id' => $cat->id]);
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_view_only_gets_403_on_every_mutation(): void
    {
        $cat = $this->cat('guarded');
        $viewer = $this->adminWith(['view-categories']);
        $calls = [['create', []], ['edit', [$cat->id]], ['store', []], ['update', []],
            ['toggleActive', [$cat->id]], ['delete', [$cat->id]]];
        foreach ($calls as [$method, $args]) {
            Livewire::actingAs($viewer)->test(Categories::class)->call($method, ...$args)->assertForbidden();
        }

        $this->assertDatabaseHas('event_categories', ['id' => $cat->id, 'is_active' => true]);
    }

    public function test_without_view_permission_screen_is_403(): void
    {
        $u = $this->adminWith([]);
        $this->actingAs($u)->get(route('admin.categories'))->assertForbidden();
        Livewire::actingAs($u)->test(Categories::class)->assertForbidden();
    }
}

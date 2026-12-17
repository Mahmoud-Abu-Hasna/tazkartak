<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Livewire\Home;
use App\Livewire\Search;
use App\Models\Event;
use App\Models\EventCategory;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontCategoryBranchTest extends TestCase
{
    use RefreshDatabase;

    private EventCategory $parent;

    private EventCategory $child;

    private EventCategory $otherChild;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        app(CountryContext::class)->setCountry('SA');

        $this->parent = EventCategory::where('slug', 'sports')->firstOrFail();
        $this->child = EventCategory::create([
            'parent_id' => $this->parent->id, 'slug' => 'zz-child-a', 'name_ar' => 'ا', 'name_en' => 'ZZ Child A', 'icon' => 'sports_soccer',
        ]);
        $this->otherChild = EventCategory::create([
            'parent_id' => $this->parent->id, 'slug' => 'zz-child-b', 'name_ar' => 'ب', 'name_en' => 'ZZ Child B', 'icon' => 'sports_soccer',
        ]);
    }

    private function eventOn(EventCategory $cat, string $title): Event
    {
        $e = Event::where('status', 'published')->where('country_id', app(CountryContext::class)->current()->id)
            ->where('starts_at', '>', now())->firstOrFail()->replicate();
        $e->slug = str($title)->slug()->toString();
        $e->title_en = $title;
        $e->title_ar = $title;
        $e->team_a_en = null;
        $e->team_b_en = null;
        $e->is_featured = false;
        $e->event_category_id = $cat->id;
        $e->save();

        return $e;
    }

    public function test_branch_ids_helper(): void
    {
        $this->assertEqualsCanonicalizing(
            [$this->parent->id, ...EventCategory::where('parent_id', $this->parent->id)->pluck('id')->all()],
            $this->parent->branchCategoryIds()
        );
        $this->assertSame([$this->child->id], $this->child->branchCategoryIds());
    }

    public function test_parent_page_lists_child_events_and_sub_page_only_its_own(): void
    {
        $this->eventOn($this->child, 'Alpha Childevent');
        $this->eventOn($this->otherChild, 'Beta Siblingevent');

        Livewire::test(Category::class, ['slug' => 'sports'])
            ->assertSee('Alpha Childevent')
            ->assertSee('Beta Siblingevent');

        Livewire::test(Category::class, ['slug' => 'zz-child-a'])
            ->assertSee('Alpha Childevent')
            ->assertDontSee('Beta Siblingevent');
    }

    public function test_search_cat_filter_is_parent_aware(): void
    {
        $this->eventOn($this->child, 'Gamma Searchchild');
        $this->eventOn($this->otherChild, 'Gamma Searchsibling');

        Livewire::test(Search::class)->set('q', 'Gamma')->set('cat', 'sports')
            ->assertSee('Gamma Searchchild')->assertSee('Gamma Searchsibling');

        Livewire::test(Search::class)->set('q', 'Gamma')->set('cat', 'zz-child-a')
            ->assertSee('Gamma Searchchild')->assertDontSee('Gamma Searchsibling');

        Livewire::test(Search::class)->set('q', 'Gamma')->set('cat', 'no-such-slug')
            ->assertDontSee('Gamma Searchchild');
    }

    public function test_inactive_subcategory_events_are_hidden_everywhere(): void
    {
        $this->eventOn($this->child, 'Epsilon Activechild');
        $this->eventOn($this->otherChild, 'Epsilon Inactivechild');
        $own = $this->eventOn($this->parent, 'Epsilon Parentown');

        $before = Livewire::test(Home::class)->viewData('categoryCounts')[$this->parent->id];

        $this->otherChild->update(['is_active' => false]);
        $expected = [$this->parent->id, ...EventCategory::where('parent_id', $this->parent->id)->where('is_active', true)->pluck('id')->all()];
        $this->assertNotContains($this->otherChild->id, $expected);
        $this->assertContains($this->child->id, $expected);
        $this->assertEqualsCanonicalizing($expected, $this->parent->fresh()->branchCategoryIds());
        $this->assertEqualsCanonicalizing($expected, $this->parent->fresh()->load('children')->branchCategoryIds());

        Livewire::test(Category::class, ['slug' => 'sports'])
            ->assertSee('Epsilon Activechild')
            ->assertSee($own->title_en)
            ->assertDontSee('Epsilon Inactivechild');

        $this->assertSame($before - 1, Livewire::test(Home::class)->viewData('categoryCounts')[$this->parent->id]);

        Livewire::test(Search::class)->set('q', 'Epsilon')->set('cat', 'sports')
            ->assertSee('Epsilon Activechild')->assertSee('Epsilon Parentown')->assertDontSee('Epsilon Inactivechild');

        Livewire::test(Search::class)->set('q', 'Epsilon')->set('cat', 'zz-child-b')
            ->assertDontSee('Epsilon Inactivechild');

        $this->get(route('category', 'zz-child-b'))->assertNotFound();
        $this->get(route('category', 'zz-child-a'))->assertOk();
    }

    public function test_home_counts_fold_child_events_into_parent(): void
    {
        $before = Livewire::test(Home::class)->viewData('categoryCounts')[$this->parent->id];

        $this->eventOn($this->child, 'Delta Countchild');
        $this->eventOn($this->otherChild, 'Delta Countsibling');

        $component = Livewire::test(Home::class);
        $counts = $component->viewData('categoryCounts');

        $this->assertSame($before + 2, $counts[$this->parent->id]);
        $this->assertFalse($counts->has($this->child->id));
        $this->assertFalse($component->viewData('categories')->contains('id', $this->child->id));
    }
}

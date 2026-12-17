<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Models\Event;
use App\Models\EventCategory;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategorySubcategoryChipsTest extends TestCase
{
    use RefreshDatabase;

    private EventCategory $parent;

    private EventCategory $childA;

    private EventCategory $childB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        app(CountryContext::class)->setCountry('SA');

        $this->parent = EventCategory::where('slug', 'sports')->firstOrFail();
        $this->childA = EventCategory::create([
            'parent_id' => $this->parent->id, 'slug' => 'zz-chip-a', 'name_ar' => 'ا', 'name_en' => 'ZZ Chip A', 'sort_order' => 90,
        ]);
        $this->childB = EventCategory::create([
            'parent_id' => $this->parent->id, 'slug' => 'zz-chip-b', 'name_ar' => 'ب', 'name_en' => 'ZZ Chip B', 'sort_order' => 91,
        ]);

        $e = Event::where('status', 'published')->where('country_id', app(CountryContext::class)->current()->id)
            ->where('starts_at', '>', now())->firstOrFail()->replicate();
        $e->slug = 'zz-chip-event';
        $e->title_en = 'ZZ Chip Event';
        $e->title_ar = 'ZZ Chip Event';
        $e->team_a_en = null;
        $e->team_b_en = null;
        $e->event_category_id = $this->childA->id;
        $e->save();
    }

    /** Whether the chip link to $slug exists in $html, and whether it carries aria-current. */
    private function chip(string $html, string $slug): ?array
    {
        $href = preg_quote(route('category', $slug), '#');
        if (! preg_match('#<a\s[^>]*href="'.$href.'"[^>]*>#', $html, $m)) {
            return null;
        }

        return ['active' => str_contains($m[0], 'aria-current="page"')];
    }

    public function test_parent_page_shows_all_active_and_a_chip_per_child(): void
    {
        $html = Livewire::test(Category::class, ['slug' => 'sports'])->html();

        $all = $this->chip($html, 'sports');
        $this->assertNotNull($all);
        $this->assertTrue($all['active']);

        foreach (['zz-chip-a', 'zz-chip-b', 'football'] as $slug) {
            $chip = $this->chip($html, $slug);
            $this->assertNotNull($chip, "missing chip $slug");
            $this->assertFalse($chip['active']);
        }
        $this->assertStringContainsString('ZZ Chip A', $html);
        $this->assertStringContainsString('aria-label="Sports subcategories"', $html);
    }

    public function test_subcategory_page_shows_same_row_with_child_active(): void
    {
        $html = Livewire::test(Category::class, ['slug' => 'zz-chip-a'])->html();

        $this->assertFalse($this->chip($html, 'sports')['active']);
        $this->assertTrue($this->chip($html, 'zz-chip-a')['active']);
        $this->assertFalse($this->chip($html, 'zz-chip-b')['active']);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    }

    public function test_childless_top_level_category_renders_no_chip_row(): void
    {
        EventCategory::create(['slug' => 'zz-lonely', 'name_ar' => 'وحيد', 'name_en' => 'ZZ Lonely']);

        $component = Livewire::test(Category::class, ['slug' => 'zz-lonely']);

        $this->assertNull($component->viewData('chipParent'));
        $this->assertStringNotContainsString('subcategories"', $component->html());
        $this->assertStringNotContainsString('aria-current="page"', $component->html());
    }

    public function test_chip_row_is_localized_in_arabic(): void
    {
        $this->app->setLocale('ar');
        $html = Livewire::test(Category::class, ['slug' => 'zz-chip-a'])->html();

        $this->assertStringContainsString('الكل', $html);
        $this->assertStringContainsString('aria-label="الفئات الفرعية لـ رياضة"', $html);
    }
}

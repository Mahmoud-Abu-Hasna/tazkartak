<?php

namespace Tests\Feature;

use App\Models\EventCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderCategoryOverflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        // Neutralise seeded categories so the header list is fully controlled by the test.
        EventCategory::query()->update(['is_active' => false]);
    }

    /** @return array<int, EventCategory> */
    private function makeCategories(int $n): array
    {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $out[] = EventCategory::create([
                'slug' => "hdr-cat-$i", 'name_ar' => "فئة $i", 'name_en' => "HdrCat$i",
                'is_active' => true, 'sort_order' => $i, 'parent_id' => null,
            ]);
        }

        return $out;
    }

    /** The desktop sub-nav markup only (mobile chips list every category). */
    private function desktopNav(string $html): string
    {
        $this->assertSame(1, preg_match('#<nav class="hidden border-t.*?</nav>#s', $html, $m), 'desktop sub-nav not found');

        return $m[0];
    }

    public function test_six_or_fewer_categories_render_inline_without_others_trigger(): void
    {
        $this->makeCategories(6);

        $res = $this->get(route('home'))->assertOk();
        $nav = $this->desktopNav($res->getContent());

        for ($i = 1; $i <= 6; $i++) {
            $this->assertStringContainsString("HdrCat$i", $nav);
        }
        $this->assertStringNotContainsString(__('layout.header.more_categories_label'), $nav);
        $this->assertStringNotContainsString('role="menu"', $nav);
    }

    public function test_more_than_six_categories_roll_the_rest_into_others_popup(): void
    {
        $this->makeCategories(8);

        $res = $this->get(route('home'))->assertOk();
        $nav = $this->desktopNav($res->getContent());

        $this->assertStringContainsString(__('layout.header.more_categories_label'), $nav);
        $this->assertStringContainsString('>'.__('layout.header.more_categories').'<', $nav);

        // Split at the popup: everything before it is inline, everything after is the popup.
        [$inline, $popup] = explode('role="menu"', $nav, 2);
        for ($i = 1; $i <= 6; $i++) {
            $this->assertStringContainsString("HdrCat$i<", $inline);
            $this->assertStringNotContainsString("HdrCat$i<", $popup);
        }
        foreach ([7, 8] as $i) {
            $this->assertStringNotContainsString("HdrCat$i<", $inline);
            $this->assertStringContainsString("HdrCat$i<", $popup);
            $this->assertStringContainsString('href="'.route('category', "hdr-cat-$i").'"', $popup);
        }
    }
}

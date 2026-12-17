<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Livewire\Home;
use App\Models\EventCategory;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryIconFromDbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        app(CountryContext::class)->setCountry('SA');
    }

    /** The Material Symbol glyph rendered right before the given text. */
    private function iconBefore(string $html, string $text): ?string
    {
        $t = preg_quote($text, '#');

        return preg_match('#material-symbols-outlined[^>]*>\s*([a-z_]+)\s*</span>\s*'.$t.'#', $html, $m) ? $m[1] : null;
    }

    public function test_seeded_parents_carry_the_previous_hardcoded_icons(): void
    {
        foreach (['sports' => 'sports_soccer', 'concerts' => 'music_note', 'theatre' => 'theater_comedy', 'family' => 'celebration'] as $slug => $icon) {
            $this->assertSame($icon, EventCategory::where('slug', $slug)->value('icon'));
        }
    }

    public function test_null_icon_falls_back_to_confirmation_number(): void
    {
        $this->assertSame('confirmation_number', (new EventCategory)->display_icon);
        $this->assertSame('confirmation_number', (new EventCategory(['icon' => '']))->display_icon);
        $this->assertSame('mic', (new EventCategory(['icon' => 'mic']))->display_icon);
    }

    public function test_parent_category_page_renders_db_icon(): void
    {
        $html = Livewire::test(Category::class, ['slug' => 'sports'])->html();

        $this->assertSame('sports_soccer', $this->iconBefore($html, 'Sports'));
    }

    public function test_subcategory_page_renders_its_own_icon(): void
    {
        $html = Livewire::test(Category::class, ['slug' => 'basketball'])->html();

        $this->assertSame('sports_basketball', $this->iconBefore($html, 'Basketball'));
    }

    public function test_icon_is_read_from_db_not_a_hardcoded_map(): void
    {
        EventCategory::where('slug', 'sports')->update(['icon' => 'stadium']);

        $html = Livewire::test(Category::class, ['slug' => 'sports'])->html();

        $this->assertSame('stadium', $this->iconBefore($html, 'Sports'));
    }

    public function test_category_with_null_icon_renders_fallback(): void
    {
        EventCategory::where('slug', 'sports')->update(['icon' => null]);

        $html = Livewire::test(Category::class, ['slug' => 'sports'])->html();

        $this->assertSame('confirmation_number', $this->iconBefore($html, 'Sports'));
    }

    public function test_home_quick_bar_tiles_render_db_icons(): void
    {
        $html = Livewire::test(Home::class)->html();

        foreach (['sports_soccer', 'music_note', 'theater_comedy', 'celebration'] as $icon) {
            $this->assertStringContainsString('text-[28px]">'.$icon.'</span>', $html);
        }
    }
}

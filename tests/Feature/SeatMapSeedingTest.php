<?php

namespace Tests\Feature;

use App\Livewire\Event\Show;
use App\Models\Event;
use App\Models\Listing;
use App\Support\SeatMap\TemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeatMapSeedingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    public static function templateEvents(): array
    {
        return [
            'football_stadium' => ['Capital Derby', 'football_stadium'],
            'concert_stage' => ['Orchestra of Eastern Classics', 'concert_stage'],
            'arena_center' => ['Dubai Music Night', 'arena_center'],
            'athletics_track' => ['Jeddah Athletics Meet', 'athletics_track'],
            'tennis_court' => ['Riyadh Open Tennis', 'tennis_court'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('templateEvents')]
    public function test_each_template_has_a_seeded_event_with_its_slots(string $title, string $key): void
    {
        $event = Event::where('title_en', $title)->firstOrFail();

        $this->assertSame(['kind' => 'template', 'key' => $key], array_intersect_key($event->resolvedSeatMap(), ['kind' => 1, 'key' => 1]));
        $this->assertSame(
            TemplateRegistry::slotCodes($key),
            $event->sectors()->orderBy('sort_order')->pluck('code')->all(),
        );
        $this->assertTrue($event->sectors->every(fn ($s) => $s->shape === null));
        $this->assertGreaterThan(0, Listing::where('event_id', $event->id)->count());
    }

    public function test_kingdom_arena_event_is_custom_svg(): void
    {
        $event = Event::where('title_en', 'Saudi Classic')->firstOrFail();
        $this->assertSame('custom_svg', $event->resolvedSeatMap()['kind']);
    }

    public function test_plain_event_resolves_to_bowl(): void
    {
        $event = Event::where('title_en', 'Roshn League • Ittihad vs Taawoun')->firstOrFail();
        $this->assertNull($event->layout_key);
        $this->assertSame('bowl', $event->resolvedSeatMap()['kind']);
    }

    public function test_venue_default_applies_to_event_without_own_layout(): void
    {
        $event = Event::where('title_en', 'Roshn League • Nassr vs Ettifaq')->with('venue')->firstOrFail();
        $this->assertNull($event->layout_key);
        $this->assertSame('football_stadium', $event->venue->default_layout_key);
        $map = $event->resolvedSeatMap();
        $this->assertSame('template', $map['kind']);
        $this->assertSame('football_stadium', $map['key']);
        $this->assertSame(TemplateRegistry::slotCodes('football_stadium'), $event->sectors()->orderBy('sort_order')->pluck('code')->all());
    }

    public function test_every_seeded_listing_points_at_a_sector_of_its_own_event(): void
    {
        $this->assertSame(0, Listing::whereDoesntHave('sector', fn ($q) => $q->whereColumn('event_id', 'listings.event_id'))->count());
    }

    public function test_template_event_page_renders_sector_groups(): void
    {
        $event = Event::where('title_en', 'Capital Derby')->firstOrFail();

        Livewire::test(Show::class, ['slug' => $event->slug])
            ->assertSeeHtml('data-sector=');
    }
}

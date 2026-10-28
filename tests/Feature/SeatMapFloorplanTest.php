<?php

namespace Tests\Feature;

use App\Livewire\Event\Show;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeatMapFloorplanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    public function test_floorplan_sector_codes_are_a_subset_of_the_events_sectors(): void
    {
        $event = Event::where('title_en', 'Saudi Classic')->with(['venue', 'sectors'])->firstOrFail();

        $this->assertNotNull($event->venue->map_svg);

        $mapCodes = $event->venue->mapSvgSectorCodes();
        $sectorCodes = $event->sectors->pluck('code')->all();

        $this->assertNotEmpty($mapCodes);
        // Every clickable area on the floorplan must correspond to a real sector (no drift).
        $this->assertEmpty(array_diff($mapCodes, $sectorCodes), 'Floorplan has data-sector codes not in event_sectors');
    }

    public function test_event_with_a_floorplan_renders_it_instead_of_the_bowl(): void
    {
        $event = Event::where('title_en', 'Saudi Classic')->firstOrFail();

        Livewire::test(Show::class, ['slug' => $event->slug])
            ->assertSeeHtml('data-sector="R1"')   // floorplan area
            ->assertDontSeeHtml('<polygon');       // not the generated bowl
    }

    public function test_event_without_a_floorplan_falls_back_to_the_bowl(): void
    {
        // Voice of the Earth • Talal Maddah's venue has no map_svg.
        $event = Event::where('title_en', 'Voice of the Earth • Talal Maddah')->firstOrFail();

        Livewire::test(Show::class, ['slug' => $event->slug])
            ->assertSeeHtml('<polygon')            // generated bowl geometry
            ->assertDontSeeHtml('data-sector=');
    }

    public function test_selecting_a_sector_on_a_floorplan_event_still_filters_listings(): void
    {
        $event = Event::where('title_en', 'Saudi Classic')->firstOrFail();

        Livewire::test(Show::class, ['slug' => $event->slug])
            ->call('selectSector', 'R1')
            ->assertSet('sector', 'R1')
            ->call('selectSector', 'R1') // toggles off
            ->assertSet('sector', null);
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Event\Show;
use App\Models\Event;
use App\Services\Checkout\OrderService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function slug(): string
    {
        // Saudi Classic — seeded with an R1 (adjacent ×2) and a G1 (single) listing.
        return Event::where('title_en', 'Saudi Classic')->value('slug');
    }

    public function test_detail_renders_sector_codes_and_guarantee_badge(): void
    {
        Livewire::test(Show::class, ['slug' => $this->slug()])
            ->assertSee('R1')
            ->assertSee('G1')
            ->assertSee('B2')
            ->assertSee('General Admission')
            ->assertSee(__('layout.guarantee_badge'));
    }

    public function test_selecting_a_sector_filters_the_listings(): void
    {
        // Per-listing all-in totals (ticket + service fee + VAT) are unique to each
        // offer card, so they isolate listing filtering from the hero "from" price
        // and the sector legend, which also surface prices now.
        $r1 = Money::of(OrderService::priceBreakdown(66000, 2, 1500)['total'], 'SAR')->format('en'); // R1 adjacent ×2
        $g1 = Money::of(OrderService::priceBreakdown(44000, 1, 1500)['total'], 'SAR')->format('en'); // G1 single

        $component = Livewire::test(Show::class, ['slug' => $this->slug()]);
        $component->assertSee($r1)->assertSee($g1); // both listings before filtering

        $component->call('selectSector', 'R1')
            ->assertSee($r1)
            ->assertDontSee($g1);

        $component->call('selectSector', 'G1') // toggles off R1, selects G1
            ->assertSee($g1)
            ->assertDontSee($r1);
    }

    public function test_adjacent_only_filter_narrows_listings(): void
    {
        $r1 = Money::of(OrderService::priceBreakdown(66000, 2, 1500)['total'], 'SAR')->format('en'); // adjacent ×2
        $g1 = Money::of(OrderService::priceBreakdown(44000, 1, 1500)['total'], 'SAR')->format('en'); // single, not adjacent

        Livewire::test(Show::class, ['slug' => $this->slug()])
            ->set('adjacentOnly', true)
            ->assertSee($r1)
            ->assertDontSee($g1);
    }
}

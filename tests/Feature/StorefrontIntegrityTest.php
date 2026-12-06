<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Livewire\Sell\Wizard;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\Event;
use App\Models\Listing;
use App\Services\CountryContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Phase 5 — storefront multi-country & listing integrity (U3–U10). */
class StorefrontIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    // ---- 5.2 Category price bands --------------------------------------------------------

    public function test_category_bands_scale_with_a_three_decimal_currency(): void
    {
        app(CountryContext::class)->setCountry('KW'); // KWD, exponent 3
        $event = Event::where('title_en', 'The Big Family Show')->firstOrFail();
        // One 300 KWD listing (300 000 minor) must land in "mid" (200–500 KWD), not "premium".
        $event->listings()->where('status', Listing::STATUS_ACCEPTED)->update(['price_minor' => 300000]);

        $titles = fn (string $band) => Livewire::test(Category::class, ['slug' => 'family'])
            ->set('band', $band)->viewData('events')->pluck('title_en')->all();

        $this->assertContains('The Big Family Show', $titles('mid'));
        $this->assertNotContains('The Big Family Show', $titles('premium'));
        $this->assertNotContains('The Big Family Show', $titles('value'));

        $event->listings()->where('status', Listing::STATUS_ACCEPTED)->update(['price_minor' => 44000]); // 44 KWD
        $this->assertContains('The Big Family Show', $titles('value'));
        $this->assertNotContains('The Big Family Show', $titles('mid'));
    }

    public function test_category_bands_unchanged_for_two_decimal_currency(): void
    {
        app(CountryContext::class)->setCountry('SA');
        $titles = fn (string $band) => Livewire::test(Category::class, ['slug' => 'sports'])
            ->set('band', $band)->viewData('events')->pluck('title_en')->all();

        // Saudi Classic has a 440 SAR (44000) and 660 SAR (66000) listing → mid and premium, not value.
        $this->assertContains('Saudi Classic', $titles('mid'));
        $this->assertContains('Saudi Classic', $titles('premium'));
    }

    // ---- 5.3 / 5.4 / 5.5 sell wizard -----------------------------------------------------

    protected function saudiClassic(): Event
    {
        return Event::where('title_en', 'Saudi Classic')->with('sectors')->firstOrFail();
    }

    protected function pdf(string $name = 'ticket.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    public function test_sector_from_another_event_is_rejected_and_own_sector_passes(): void
    {
        $event = $this->saudiClassic();
        $foreign = Event::where('id', '!=', $event->id)->firstOrFail()->sectors()->firstOrFail();
        $own = $event->sectors->firstWhere('code', 'R1');
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $foreign->id)->set('price', 100)->set('quantity', 1)
            ->call('nextStep')
            ->assertHasErrors('event_sector_id')
            ->assertSet('step', 2)
            ->set('event_sector_id', $own->id)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 3);
    }

    public function test_submit_revalidates_sector_scope(): void
    {
        Storage::fake('tickets');
        $event = $this->saudiClassic();
        $foreign = Event::where('id', '!=', $event->id)->firstOrFail()->sectors()->firstOrFail();
        $user = User::factory()->create();
        $before = Listing::count();

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $event->sectors->first()->id)->set('price', 100)->set('quantity', 1)
            ->call('nextStep')
            ->set('event_sector_id', $foreign->id) // tampered after step 2
            ->set('pdfs.0', $this->pdf())
            ->call('submit')
            ->assertHasErrors('event_sector_id');

        $this->assertSame($before, Listing::count());
        $this->assertSame([], Storage::disk('tickets')->allFiles());
    }

    public function test_submit_refuses_an_ended_event(): void
    {
        Storage::fake('tickets');
        $event = $this->saudiClassic();
        $user = User::factory()->create();
        $sector = $event->sectors->firstWhere('code', 'R1');

        $component = Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)->set('price', 100)->set('quantity', 1)
            ->call('nextStep')
            ->set('pdfs.0', $this->pdf());

        $event->update(['starts_at' => now()->subDay()]); // event ended after the form was filled
        $before = Listing::count();

        $component->call('submit')->assertStatus(404);
        $this->assertSame($before, Listing::count());
        $this->assertSame([], Storage::disk('tickets')->allFiles());

    }

    public function test_submit_succeeds_for_an_upcoming_event(): void
    {
        Storage::fake('tickets');
        $event = $this->saudiClassic();
        $this->assertTrue($event->starts_at->isFuture());
        $user = User::factory()->create();
        $before = Listing::count();

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $event->sectors->firstWhere('code', 'R1')->id)->set('price', 100)->set('quantity', 1)
            ->call('nextStep')
            ->set('pdfs.0', $this->pdf())
            ->call('submit')
            ->assertSet('done', true);

        $this->assertSame($before + 1, Listing::count());
    }

    public function test_failed_submit_leaves_no_orphaned_pdfs(): void
    {
        Storage::fake('tickets');
        $event = $this->saudiClassic();
        $user = User::factory()->create();
        $sector = $event->sectors->firstWhere('code', 'G1');
        $before = Listing::count();

        $component = Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)->set('price', 100)->set('quantity', 3)
            ->call('nextStep')
            ->set('pdfs.0', $this->pdf('a.pdf'))->set('pdfs.1', $this->pdf('b.pdf'))->set('pdfs.2', $this->pdf('c.pdf'));

        $n = 0;
        Listing::creating(function () use (&$n) {
            if (++$n === 2) {
                throw new \RuntimeException('boom');
            }
        });

        try {
            $component->call('submit');
            $this->fail('Expected the forced failure to surface.');
        } catch (\RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }

        $this->assertSame($before, Listing::count()); // rolled back
        $this->assertSame([], Storage::disk('tickets')->allFiles()); // PDF from listing #1 cleaned up
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Sell\Wizard;
use App\Models\Event;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SellFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
    }

    protected function event(): Event
    {
        return Event::where('title_en', 'Saudi Classic')->with('sectors')->first();
    }

    protected function pdf(string $name = 'ticket.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    public function test_guests_are_redirected_from_the_sell_page(): void
    {
        $this->get('/sell')->assertRedirect(route('login'));
    }

    public function test_adjacent_seats_create_one_listing_with_a_private_pdf(): void
    {
        $user = User::factory()->create(['is_seller' => false]);
        $event = $this->event();
        $sector = $event->sectors->firstWhere('code', 'R1');

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)
            ->set('price', 300)
            ->set('quantity', 2)
            ->set('is_adjacent', true)
            ->call('nextStep')
            ->set('pdfs.0', $this->pdf())
            ->call('submit')
            ->assertSet('done', true);

        $listings = Listing::where('seller_id', $user->id)->get();
        $this->assertCount(1, $listings);
        $this->assertSame(2, $listings[0]->quantity);
        $this->assertTrue($listings[0]->is_adjacent);
        $this->assertSame(Listing::STATUS_PENDING, $listings[0]->status);
        $this->assertSame(30000, $listings[0]->price_minor); // 300 × 10^2
        Storage::disk('tickets')->assertExists($listings[0]->pdf_path);
        $this->assertTrue($user->fresh()->is_seller); // became a seller on first listing
    }

    public function test_separate_seats_create_one_listing_per_ticket(): void
    {
        $user = User::factory()->create();
        $event = $this->event();
        $sector = $event->sectors->firstWhere('code', 'G1');

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)
            ->set('price', 150)
            ->set('quantity', 3)
            ->set('is_adjacent', false)
            ->call('nextStep')
            ->set('pdfs.0', $this->pdf('a.pdf'))
            ->set('pdfs.1', $this->pdf('b.pdf'))
            ->set('pdfs.2', $this->pdf('c.pdf'))
            ->call('submit')
            ->assertSet('done', true);

        $listings = Listing::where('seller_id', $user->id)->get();
        $this->assertCount(3, $listings);
        $this->assertTrue($listings->every(fn ($l) => $l->quantity === 1 && ! $l->is_adjacent));
        $this->assertSame(3, Storage::disk('tickets')->allFiles() ? count(Storage::disk('tickets')->allFiles()) : 0);
    }

    public function test_non_pdf_uploads_are_rejected(): void
    {
        $user = User::factory()->create();
        $event = $this->event();
        $sector = $event->sectors->firstWhere('code', 'R1');
        $seededListings = \App\Models\Listing::count();

        Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)->set('price', 100)->set('quantity', 1)
            ->call('nextStep')
            ->set('pdfs.0', UploadedFile::fake()->image('seat.jpg'))
            ->call('submit')
            ->assertHasErrors('pdfs.0');

        $this->assertSame($seededListings, \App\Models\Listing::count()); // only the seeded listings remain
    }

    public function test_listing_transitions_are_guarded(): void
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $listing->markSold();
        $this->assertSame(Listing::STATUS_SOLD, $listing->fresh()->status);

        $this->expectException(\DomainException::class);
        $listing->markRejected('too late'); // sold → rejected is illegal
    }
}

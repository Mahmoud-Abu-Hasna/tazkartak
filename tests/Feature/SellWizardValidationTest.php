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

/** Gaps beyond SellFlowTest / StorefrontIntegrityTest: PDF content/size/count validation, price/qty bounds, private storage. */
class SellWizardValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
        Storage::fake('public');
    }

    protected function event(): Event
    {
        return Event::where('title_en', 'Saudi Classic')->with('sectors')->firstOrFail();
    }

    protected function pdf(string $name = 'ticket.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
    }

    /** Wizard positioned on step 3 for the given quantity. */
    protected function onStep3(User $user, int $qty = 1, bool $adjacent = false, $price = 100)
    {
        $event = $this->event();

        return Livewire::actingAs($user)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $event->sectors->firstWhere('code', 'G1')->id)
            ->set('price', $price)->set('quantity', $qty)->set('is_adjacent', $adjacent)
            ->call('nextStep');
    }

    public function test_an_oversized_pdf_is_rejected(): void
    {
        $user = User::factory()->create();
        $before = Listing::count();

        $this->onStep3($user)
            ->set('pdfs.0', UploadedFile::fake()->create('big.pdf', 15361, 'application/pdf'))
            ->call('submit')
            ->assertHasErrors('pdfs.0');

        $this->assertSame($before, Listing::count());
    }

    public function test_one_pdf_per_separate_seat_is_required(): void
    {
        $user = User::factory()->create();
        $before = Listing::count();

        $this->onStep3($user, 3, false)
            ->set('pdfs.0', $this->pdf('a.pdf'))->set('pdfs.1', $this->pdf('b.pdf'))
            ->call('submit')
            ->assertHasErrors('pdfs.2'); // slot 3 has no file

        $this->assertSame($before, Listing::count());
    }

    public function test_missing_pdf_is_rejected(): void
    {
        $user = User::factory()->create();
        $before = Listing::count();

        $this->onStep3($user)->call('submit')->assertHasErrors('pdfs.0');

        $this->assertSame($before, Listing::count());
    }

    public function test_price_and_quantity_bounds_are_enforced_on_step_two(): void
    {
        $user = User::factory()->create();
        $event = $this->event();
        $sector = $event->sectors->firstWhere('code', 'G1');

        foreach ([['price' => 0, 'quantity' => 1], ['price' => -5, 'quantity' => 1],
                  ['price' => 100, 'quantity' => 0], ['price' => 100, 'quantity' => 11]] as $case) {
            Livewire::actingAs($user)->test(Wizard::class)
                ->set('event_id', $event->id)->call('nextStep')
                ->set('event_sector_id', $sector->id)
                ->set('price', $case['price'])->set('quantity', $case['quantity'])
                ->call('nextStep')
                ->assertHasErrors()
                ->assertSet('step', 2);
        }
    }

    public function test_submitted_pdf_lives_on_the_private_disk_only(): void
    {
        $user = User::factory()->create();

        $this->onStep3($user)->set('pdfs.0', $this->pdf())->call('submit')->assertSet('done', true);

        $listing = Listing::where('seller_id', $user->id)->firstOrFail();
        Storage::disk('tickets')->assertExists($listing->pdf_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame('private', config('filesystems.disks.tickets.visibility'));
        $this->assertFalse((bool) config('filesystems.disks.tickets.serve'));
        $this->assertArrayNotHasKey('url', config('filesystems.disks.tickets'));
    }

    public function test_decimal_price_is_converted_to_minor_units_without_float_drift(): void
    {
        $user = User::factory()->create();

        $this->onStep3($user, 1, false, '19.99')->set('pdfs.0', $this->pdf())->call('submit')->assertSet('done', true);

        $this->assertSame(1999, (int) Listing::where('seller_id', $user->id)->firstOrFail()->price_minor);
    }
}

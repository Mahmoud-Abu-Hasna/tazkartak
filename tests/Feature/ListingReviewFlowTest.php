<?php

namespace Tests\Feature;

use App\Livewire\Admin\Listings as AdminListings;
use App\Livewire\Checkout;
use App\Livewire\Sell\Wizard;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Gaps beyond AdminListingReviewTest: reviewer stamping, state guards, and the buyability gate. */
class ListingReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    protected function listingIn(string $status): Listing
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->firstOrFail();
        $listing->forceFill(['status' => $status])->save();

        return $listing;
    }

    protected function buyer(): User
    {
        return User::factory()->create(['is_buyer' => true]);
    }

    public function test_accept_and_reject_stamp_the_reviewing_admin(): void
    {
        $admin = $this->admin();
        $a = $this->listingIn(Listing::STATUS_PENDING);
        $b = Listing::where('status', Listing::STATUS_ACCEPTED)->firstOrFail();
        $b->forceFill(['status' => Listing::STATUS_PENDING])->save();

        Livewire::actingAs($admin)->test(AdminListings::class)
            ->call('accept', $a->id)
            ->call('startReject', $b->id)
            ->set('rejectReason', 'Blurry ticket')
            ->call('reject');

        $this->assertSame($admin->id, (int) $a->fresh()->reviewed_by);
        $this->assertSame(Listing::STATUS_ACCEPTED, $a->fresh()->status);
        $this->assertNull($a->fresh()->rejection_reason);
        $this->assertSame($admin->id, (int) $b->fresh()->reviewed_by);
        $this->assertNotNull($b->fresh()->reviewed_at);
    }

    public function test_only_pending_listings_can_be_reviewed(): void
    {
        foreach ([Listing::STATUS_ACCEPTED, Listing::STATUS_REJECTED, Listing::STATUS_SOLD] as $status) {
            $listing = $this->listingIn($status);

            Livewire::actingAs($this->admin())->test(AdminListings::class)
                ->call('accept', $listing->id)->assertNotFound();
            $this->assertSame($status, $listing->fresh()->status);

            Livewire::actingAs($this->admin())->test(AdminListings::class)
                ->call('startReject', $listing->id)->set('rejectReason', 'too late')->call('reject')->assertNotFound();
            $this->assertSame($status, $listing->fresh()->status);
            $this->assertNull($listing->fresh()->rejection_reason);
        }
    }

    public function test_a_rejected_listing_cannot_be_re_accepted_at_model_level(): void
    {
        $listing = $this->listingIn(Listing::STATUS_PENDING);
        $listing->markRejected('bad pdf', $this->admin()->id);

        $this->expectException(\DomainException::class);
        $listing->fresh()->markAccepted($this->admin()->id);
    }

    public function test_pending_and_rejected_listings_cannot_be_bought(): void
    {
        foreach ([Listing::STATUS_PENDING, Listing::STATUS_REJECTED] as $status) {
            $listing = $this->listingIn($status);
            $buyer = $this->buyer();

            try {
                app(OrderService::class)->reserve($listing, $buyer);
                $this->fail("{$status} listing was reservable");
            } catch (\DomainException) {
                // expected
            }

            Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])->assertRedirect();
            $this->assertSame(0, Order::where('buyer_id', $buyer->id)->count());
        }
    }

    public function test_seller_submission_becomes_buyable_only_after_admin_accepts(): void
    {
        $seller = User::factory()->create();
        $event = Event::where('title_en', 'Saudi Classic')->with('sectors')->firstOrFail();
        $sector = $event->sectors->firstWhere('code', 'R1');

        Livewire::actingAs($seller)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)->set('price', 200)->set('quantity', 1)->call('nextStep')
            ->set('pdfs.0', UploadedFile::fake()->createWithContent('t.pdf', "%PDF-1.4\n%%EOF"))
            ->call('submit')->assertSet('done', true);

        $listing = Listing::where('seller_id', $seller->id)->firstOrFail();
        $this->assertSame(Listing::STATUS_PENDING, $listing->status);

        $buyer = $this->buyer();
        try {
            app(OrderService::class)->reserve($listing, $buyer);
            $this->fail('pending listing was reservable');
        } catch (\DomainException) {
        }

        Livewire::actingAs($this->admin())->test(AdminListings::class)->call('accept', $listing->id);

        $order = app(OrderService::class)->reserve($listing->fresh(), $buyer);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Category;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Models\Country;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use App\Services\Payments\PaymentResult;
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

    // ---- 5.5 U9 dashboard pagination / U10 buyer cancels a pending order -----------------

    protected function pendingOrderFor(User $buyer): Order
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->firstOrFail();

        return app(OrderService::class)->reserve($listing, $buyer);
    }

    public function test_dashboard_paginates_orders_and_listings(): void
    {
        $user = User::factory()->create(['is_seller' => true]);
        $country = Country::firstOrFail();
        foreach (range(1, 12) as $i) {
            Order::create([
                'order_number' => 'TK-T-'.$i, 'buyer_id' => $user->id, 'country_id' => $country->id,
                'currency' => $country->currency_code, 'status' => Order::STATUS_PENDING,
            ]);
        }
        $event = Event::firstOrFail();
        foreach (range(1, 11) as $i) {
            Listing::create([
                'event_id' => $event->id, 'event_sector_id' => $event->sectors()->firstOrFail()->id,
                'seller_id' => $user->id, 'quantity' => 1, 'price_minor' => 1000,
                'currency' => $country->currency_code, 'status' => Listing::STATUS_PENDING,
            ]);
        }

        $c = Livewire::actingAs($user)->test(DashboardIndex::class);
        $this->assertCount(10, $c->viewData('orders')->items());
        $this->assertTrue($c->viewData('orders')->hasPages());
        $this->assertSame(12, $c->viewData('ordersTotal'));
        $this->assertCount(10, $c->viewData('listings')->items());
        $this->assertSame(11, $c->viewData('listingsTotal'));

        $c->set('paginators.ordersPage', 2);
        $this->assertCount(2, $c->viewData('orders')->items());
    }

    public function test_buyer_cancels_own_pending_order_with_manual_payment_records_refund_and_frees_seat(): void
    {
        $buyer = User::factory()->create();
        $order = $this->pendingOrderFor($buyer);
        $listingId = $order->items()->value('listing_id');
        $payment = Payment::create([
            'order_id' => $order->id, 'gateway' => 'manual_bank', 'method_code' => 'bank_transfer',
            'amount_minor' => $order->total_minor, 'currency' => $order->currency,
            'status' => Payment::STATUS_PENDING_REVIEW,
        ]);

        Livewire::actingAs($buyer)->test(DashboardIndex::class)
            ->call('cancelPendingOrder', $order->id);

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $refund = Transaction::where('order_id', $order->id)->sole(); // tracked, not untracked money
        $this->assertSame(Transaction::TYPE_REFUND, $refund->type);
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame($buyer->id, $refund->user_id);
        $this->assertSame('buyer_cancelled', $refund->meta['reason']);
        $this->assertSame(Listing::STATUS_ACCEPTED, Listing::find($listingId)->status); // never sold

        // Seat freed: another buyer can now reserve the same listing.
        $other = User::factory()->create();
        $again = app(OrderService::class)->reserve(Listing::find($listingId), $other);
        $this->assertSame(Order::STATUS_PENDING, $again->status);
    }

    public function test_non_owner_cannot_cancel_a_pending_order(): void
    {
        $order = $this->pendingOrderFor(User::factory()->create());
        $intruder = User::factory()->create();

        Livewire::actingAs($intruder)->test(DashboardIndex::class)
            ->call('cancelPendingOrder', $order->id)
            ->assertStatus(404);

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_paid_and_attended_orders_are_not_cancellable_by_the_buyer(): void
    {
        $buyer = User::factory()->create();
        $escrow = app(EscrowService::class);

        foreach ([Order::STATUS_PAID, Order::STATUS_ATTENDED] as $status) {
            $order = $this->pendingOrderFor($buyer);
            $order->forceFill(['status' => $status])->save();

            $this->assertFalse($escrow->cancelPendingByBuyer($order));
            Livewire::actingAs($buyer)->test(DashboardIndex::class)->call('cancelPendingOrder', $order->id);
            $this->assertSame($status, $order->fresh()->status);

            $order->forceFill(['status' => Order::STATUS_CANCELLED])->save(); // free the listing for next loop
        }
    }

    public function test_pending_order_with_a_paid_or_initiated_payment_is_not_cancelled(): void
    {
        $buyer = User::factory()->create();
        $order = $this->pendingOrderFor($buyer);
        Payment::create([
            'order_id' => $order->id, 'gateway' => 'myfatoorah', 'amount_minor' => $order->total_minor,
            'currency' => $order->currency, 'status' => Payment::STATUS_INITIATED,
        ]);

        $this->assertFalse(app(EscrowService::class)->cancelPendingByBuyer($order));
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_buyer_cancelling_a_pending_order_with_no_payment_writes_no_refund_row(): void
    {
        $buyer = User::factory()->create();
        $order = $this->pendingOrderFor($buyer);

        $this->assertTrue(app(EscrowService::class)->cancelPendingByBuyer($order));

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
    }

    public function test_initiated_online_order_is_not_cancellable_and_late_capture_after_a_cancel_records_a_refund(): void
    {
        $buyer = User::factory()->create();
        $escrow = app(EscrowService::class);

        // In-flight gateway charge: refused, no refund row, order stays pending.
        $inflight = $this->pendingOrderFor($buyer);
        Payment::create([
            'order_id' => $inflight->id, 'gateway' => 'myfatoorah', 'amount_minor' => $inflight->total_minor,
            'currency' => $inflight->currency, 'status' => Payment::STATUS_INITIATED,
        ]);
        $this->assertFalse($escrow->cancelPendingByBuyer($inflight));
        $this->assertSame(0, Transaction::where('order_id', $inflight->id)->count());

        // Abandoned (no payment) order cancelled by the buyer, then a gateway capture lands late.
        $other = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $inflight->items()->value('listing_id'))->firstOrFail();
        $order = app(OrderService::class)->reserve($other, $buyer);
        $this->assertTrue($escrow->cancelPendingByBuyer($order));
        $result = new PaymentResult(true, 'LATE-1', $order->total_minor, $order->currency, []);

        try {
            $escrow->holdOnPayment($order, $result, 'fake');
            $this->fail('holdOnPayment must refuse a cancelled order');
        } catch (\DomainException) {
            $escrow->refundUnfulfilled($order, $result, 'fake'); // what the callback's catch does
        }

        $refund = Transaction::where('order_id', $order->id)->where('type', Transaction::TYPE_REFUND)->sole();
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame(0, Transaction::where('order_id', $order->id)->where('type', Transaction::TYPE_ESCROW_HOLD)->count());
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_category_band_falls_back_to_exponent_two_without_an_active_country(): void
    {
        Country::query()->update(['is_active' => false]);
        $this->assertNull(app(CountryContext::class)->current());

        $c = Livewire::test(Category::class, ['slug' => 'sports'])->set('band', 'mid');
        $bounds = (new \ReflectionMethod(Category::class, 'bandRange'))->invoke($c->instance());

        $this->assertSame([20001, 50000], $bounds); // 200/500 major x 10^2
    }
}

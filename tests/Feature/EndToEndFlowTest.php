<?php

namespace Tests\Feature;

use App\Livewire\Admin\Listings as AdminListings;
use App\Livewire\Admin\Orders as AdminOrders;
use App\Livewire\Sell\Wizard;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_full_sell_moderate_buy_escrow_payout_flow(): void
    {
        $admin = User::where('is_admin', true)->firstOrFail();
        $seller = User::factory()->create(['is_seller' => true]);
        $buyer = User::factory()->create(['is_buyer' => true]);
        $event = Event::where('title_en', 'Super Cup Final')->with('sectors')->firstOrFail();
        $sector = $event->sectors->firstWhere('code', 'B1');

        // 1) SELL — seller lists a ticket (ends up pending_review).
        Livewire::actingAs($seller)->test(Wizard::class)
            ->set('event_id', $event->id)->call('nextStep')
            ->set('event_sector_id', $sector->id)->set('price', 200)->set('quantity', 1)
            ->call('nextStep')
            ->set('pdfs.0', UploadedFile::fake()->createWithContent('t.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"))
            ->call('submit')->assertHasNoErrors()->assertSet('done', true);

        $listing = Listing::where('seller_id', $seller->id)->firstOrFail();
        $this->assertSame(Listing::STATUS_PENDING, $listing->status);

        // 2) MODERATE — admin accepts it.
        Livewire::actingAs($admin)->test(AdminListings::class)->call('accept', $listing->id);
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);

        // 3) BUY + PAY — buyer reserves and completes payment via the (fake) gateway callback.
        $order = app(OrderService::class)->reserve($listing->fresh(), $buyer);
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(Listing::STATUS_SOLD, $listing->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => Transaction::TYPE_ESCROW_HOLD,
            'user_id' => $seller->id, 'amount_minor' => $order->subtotal_minor, 'status' => 'pending',
        ]);

        // Buyer can now download the ticket PDF; a stranger cannot.
        $this->actingAs($buyer)->get(route('tickets.download', $listing->id))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('tickets.download', $listing->id))->assertForbidden();

        // 4) ATTENDANCE — event has passed; admin confirms, starting the payout window.
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00')); // a Sunday
        Event::whereKey($event->id)->update(['starts_at' => now()->subDay()]);
        Livewire::actingAs($admin)->test(AdminOrders::class)->call('confirmAttendance', $order->id);
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);

        // Payout is blocked until the 48 business-hour window elapses.
        Livewire::actingAs($admin)->test(AdminOrders::class)->call('releasePayout', $order->id);
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);

        // 5) PAYOUT — after the window, funds release to the seller.
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        Livewire::actingAs($admin)->test(AdminOrders::class)->call('releasePayout', $order->id);

        $order->refresh();
        $this->assertSame(Order::STATUS_RELEASED, $order->status);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => Transaction::TYPE_PAYOUT,
            'user_id' => $seller->id, 'amount_minor' => $order->subtotal_minor, 'status' => 'released',
        ]);
        // The held funds are no longer pending.
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->where('status', 'pending')->count());
    }
}

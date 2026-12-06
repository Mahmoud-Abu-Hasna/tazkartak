<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminEventCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        $this->event = Listing::where('status', Listing::STATUS_ACCEPTED)->first()->event;
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    /** A fresh accepted listing on the event under test. */
    protected function freshListing(): Listing
    {
        $copy = Listing::where('event_id', $this->event->id)->first()->replicate();
        $copy->forceFill(['status' => Listing::STATUS_ACCEPTED])->save();

        return $copy;
    }

    protected function reserved(): Order
    {
        $buyer = User::factory()->create(['is_buyer' => true]);

        return app(OrderService::class)->reserve($this->freshListing(), $buyer);
    }

    protected function paid(): Order
    {
        $order = $this->reserved();
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($order->buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        return $order->fresh();
    }

    protected function cancelViaUi(): void
    {
        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('confirmCancelEvent', $this->event->id)
            ->assertSet('cancellingEventId', $this->event->id)
            ->call('cancelEvent');
    }

    public function test_cancel_requires_the_confirm_step(): void
    {
        $order = $this->paid();

        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('cancelEvent')
            ->assertForbidden();

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertFalse($this->event->fresh()->isCancelled());
    }

    public function test_cancelling_event_refunds_paid_order_withdraws_listings_and_marks_event(): void
    {
        $order = $this->paid();
        $open = $this->freshListing();
        $pendingReview = $this->freshListing();
        $pendingReview->forceFill(['status' => Listing::STATUS_PENDING])->save();

        $this->cancelViaUi();

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id, 'type' => Transaction::TYPE_ESCROW_HOLD, 'status' => Transaction::STATUS_VOID,
        ]);
        $refund = $order->transactions()->where('type', Transaction::TYPE_REFUND)->sole();
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame($order->buyer_id, $refund->user_id);
        $this->assertSame('event_cancelled', $refund->meta['reason']);
        $this->assertSame(0, $order->payments()->where('status', Payment::STATUS_PAID)->count());
        $this->assertGreaterThan(0, $order->payments()->where('status', Payment::STATUS_REFUNDED)->count());

        $this->assertSame(Listing::STATUS_WITHDRAWN, $open->fresh()->status);
        $this->assertSame(Listing::STATUS_WITHDRAWN, $pendingReview->fresh()->status);
        $this->assertSame(0, Listing::where('event_id', $this->event->id)->where('status', Listing::STATUS_ACCEPTED)->count());
        $this->assertTrue($this->event->fresh()->isCancelled());
        $this->assertSame(0, Event::published()->whereKey($this->event->id)->count());
    }

    public function test_rerunning_the_cancel_is_a_noop(): void
    {
        $order = $this->paid();
        $this->cancelViaUi();
        $stamp = $this->event->fresh()->cancelled_at;

        $this->assertFalse(app(EscrowService::class)->refundForCancelledEvent($order->fresh()));
        $this->travel(5)->minutes();
        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('confirmCancelEvent', $this->event->id)
            ->assertSet('cancellingEventId', null);

        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', Transaction::TYPE_REFUND)->count());
        $this->assertTrue($stamp->equalTo($this->event->fresh()->cancelled_at));
    }

    public function test_attended_order_is_refunded_too(): void
    {
        $order = $this->paid();
        Event::whereKey($this->event->id)->update(['starts_at' => now()->subDay()]);
        app(EscrowService::class)->confirmAttendance($order);

        $this->cancelViaUi();

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(Transaction::STATUS_VOID, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->sole()->status);
    }

    public function test_released_order_is_not_clawed_back(): void
    {
        $order = $this->paid();
        Order::whereKey($order->id)->update(['status' => Order::STATUS_RELEASED]);

        $this->cancelViaUi();

        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_REFUND)->count());
        $this->assertFalse(app(EscrowService::class)->refundForCancelledEvent($order->fresh()));
    }

    public function test_disputed_order_is_left_to_its_flow(): void
    {
        $order = $this->paid();
        app(EscrowService::class)->flagDoubleUse($order);

        $this->cancelViaUi();

        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_REFUND)->count());
    }

    public function test_unpaid_pending_order_is_cancelled_without_a_refund_row(): void
    {
        $order = $this->reserved();

        $this->cancelViaUi();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(0, Transaction::where('order_id', $order->id)->where('type', Transaction::TYPE_REFUND)->count());
        $this->assertTrue($this->event->fresh()->isCancelled());
    }
}

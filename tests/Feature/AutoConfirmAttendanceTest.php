<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AutoConfirmAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function paidOrder(): Order
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $buyer = User::factory()->create(['is_buyer' => true]);
        $order = app(OrderService::class)->reserve($listing, $buyer);

        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        return $order->fresh();
    }

    protected function setEventStart(Order $order, Carbon $start): void
    {
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => $start]);
    }

    public function test_paid_order_past_the_fallback_window_auto_attends_and_sets_available_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00')); // Sunday
        $order = $this->paidOrder();
        $this->setEventStart($order, now()->subDays(10));

        $this->artisan('escrow:auto-attend')->assertSuccessful();

        $order->refresh();
        $this->assertSame(Order::STATUS_ATTENDED, $order->status);
        $this->assertNotNull($order->attended_confirmed_at);
        $hold = $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->first();
        $this->assertSame(Transaction::STATUS_PENDING, $hold->status);
        $this->assertNotNull($hold->available_at);
        $this->assertTrue($hold->available_at->isFuture());
    }

    public function test_disputed_order_is_left_untouched(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $this->setEventStart($order, now()->subDays(10));
        app(EscrowService::class)->flagDoubleUse($order);

        $this->artisan('escrow:auto-attend')->assertSuccessful();

        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);
        $this->assertNull($order->fresh()->attended_confirmed_at);
    }

    public function test_paid_order_with_recent_or_future_event_is_untouched(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();

        $this->setEventStart($order, now()->addDays(3));
        $this->artisan('escrow:auto-attend')->assertSuccessful();
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);

        $this->setEventStart($order, now()->subHours(5));
        $this->artisan('escrow:auto-attend')->assertSuccessful();
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_auto_attend_then_window_elapse_then_release_due_pays_out_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $this->setEventStart($order, now()->subDays(10));

        $this->artisan('escrow:auto-attend')->assertSuccessful();
        $this->artisan('escrow:release-due')->assertSuccessful();
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status); // window not elapsed

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $this->artisan('escrow:auto-attend')->assertSuccessful(); // idempotent
        $this->artisan('escrow:release-due')->assertSuccessful();

        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_PAYOUT)->count());
    }
}

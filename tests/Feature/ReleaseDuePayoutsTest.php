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

class ReleaseDuePayoutsTest extends TestCase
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

    /** Reserve + pay a listing (via the signed fake-gateway callback) → returns the paid order. */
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

    public function test_attended_order_past_its_window_is_released_and_rerun_is_a_noop(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => now()->subDay()]);
        app(EscrowService::class)->confirmAttendance($order);

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $this->artisan('escrow:release-due')->assertSuccessful();

        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_PAYOUT)->count());

        $this->artisan('escrow:release-due')->assertSuccessful();
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_PAYOUT)->count());
    }

    public function test_attended_order_still_inside_the_window_is_not_released(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => now()->subDay()]);
        app(EscrowService::class)->confirmAttendance($order);

        $this->artisan('escrow:release-due')->assertSuccessful();

        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_PAYOUT)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Admin\Orders as AdminOrders;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrdersReleasableFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function paidOrder(Listing $listing): Order
    {
        $buyer = User::factory()->create(['is_buyer' => true]);
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        return $order->fresh();
    }

    public function test_open_issue_order_is_listed_as_releasable_but_not_auto_released(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder(Listing::where('status', Listing::STATUS_ACCEPTED)->firstOrFail());
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => now()->subDay()]);
        app(EscrowService::class)->confirmAttendance($order);
        $order->forceFill(['issue_reported_at' => now(), 'issue_resolved_at' => null, 'issue_note' => 'x'])->save();

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $admin = User::where('is_admin', true)->firstOrFail();
        $ids = Livewire::actingAs($admin)->test(AdminOrders::class)
            ->set('statusFilter', 'releasable')->viewData('orders')->pluck('id')->all();
        $this->assertContains($order->id, $ids);

        $this->artisan('escrow:release-due')->assertSuccessful();
        $this->assertNotSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->where('type', 'payout')->count());
    }

    public function test_releasable_filter_returns_exactly_attended_orders_with_a_due_hold(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $listings = Listing::where('status', Listing::STATUS_ACCEPTED)->take(3)->get();
        $this->assertCount(3, $listings);

        $due = $this->paidOrder($listings[0]);
        $notDue = $this->paidOrder($listings[1]);
        $notAttended = $this->paidOrder($listings[2]);

        $escrow = app(EscrowService::class);
        foreach ([$due, $notDue] as $o) {
            Event::whereKey($o->items()->first()->listing->event_id)->update(['starts_at' => now()->subDay()]);
        }
        $escrow->confirmAttendance($due);

        // Later: $notDue is attended only now, so its 48h window is still open.
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $escrow->confirmAttendance($notDue);

        $admin = User::where('is_admin', true)->firstOrFail();
        $ids = Livewire::actingAs($admin)->test(AdminOrders::class)
            ->set('statusFilter', 'releasable')
            ->viewData('orders')->pluck('id')->all();

        $this->assertSame([$due->id], $ids);
        $this->assertSame([$due->id], Order::releasable()->pluck('id')->all());
        $this->assertNotContains($notDue->id, $ids);
        $this->assertNotContains($notAttended->id, $ids);
    }
}

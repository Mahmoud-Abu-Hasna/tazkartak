<?php

namespace Tests\Feature;

use App\Livewire\Admin\Disputes as AdminDisputes;
use App\Livewire\Admin\Orders as AdminOrders;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AdminEscrowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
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

    public function test_admin_confirms_attendance_then_releases_payout_after_the_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => now()->subDay()]);

        Livewire::actingAs($this->admin())->test(AdminOrders::class)
            ->call('confirmAttendance', $order->id);
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);

        // Before the window elapses, release is refused (flashed error, no state change).
        Livewire::actingAs($this->admin())->test(AdminOrders::class)->call('releasePayout', $order->id);
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        Livewire::actingAs($this->admin())->test(AdminOrders::class)->call('releasePayout', $order->id);
        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'type' => Transaction::TYPE_PAYOUT, 'status' => Transaction::STATUS_RELEASED]);

        Carbon::setTestNow();
    }

    public function test_refused_admin_actions_flash_translated_messages_not_raw_exception_text(): void
    {
        $order = $this->paidOrder();

        foreach (['en', 'ar'] as $locale) {
            $this->app->setLocale($locale);

            // Paid but attendance not confirmed -> payout refused.
            Livewire::actingAs($this->admin())->test(AdminOrders::class)
                ->call('releasePayout', $order->id)
                ->assertSee(__('admin.orders.payout_needs_attendance'))
                ->assertDontSee('Payout requires')
                ->assertDontSee('DomainException');
        }

        // Wrong-state guard -> translated, no English exception text.
        $this->app->setLocale('en');
        $order->update(['status' => Order::STATUS_RELEASED]);
        Livewire::actingAs($this->admin())->test(AdminOrders::class)
            ->call('flagDoubleUse', $order->id)
            ->assertSee(__('admin.orders.attendance_bad_state'))
            ->assertDontSee('Cannot flag');
    }

    public function test_admin_flags_double_use_and_collects_the_penalty(): void
    {
        $order = $this->paidOrder();

        Livewire::actingAs($this->admin())->test(AdminOrders::class)->call('flagDoubleUse', $order->id);
        $order->refresh();
        $this->assertSame(Order::STATUS_DISPUTED, $order->status);

        $penalty = $order->transactions()->where('type', Transaction::TYPE_PENALTY)->first();
        $this->assertSame(intdiv($order->subtotal_minor * 12000, 10000), $penalty->amount_minor);

        Livewire::actingAs($this->admin())->test(AdminDisputes::class)->call('markCollected', $order->id);
        $this->assertSame(Transaction::STATUS_RELEASED, $penalty->fresh()->status);
    }
}

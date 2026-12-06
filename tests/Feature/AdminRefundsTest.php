<?php

namespace Tests\Feature;

use App\Livewire\Admin\Refunds as AdminRefunds;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRefundsTest extends TestCase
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

    protected function pendingRefund(Order $order): Transaction
    {
        return Transaction::create([
            'order_id' => $order->id,
            'user_id' => $order->buyer_id,
            'type' => Transaction::TYPE_REFUND,
            'amount_minor' => $order->total_minor,
            'currency' => $order->currency,
            'status' => Transaction::STATUS_PENDING,
            'meta' => ['reason' => 'unfulfilled_listing'],
        ]);
    }

    public function test_pending_refund_is_listed_and_can_be_marked_refunded(): void
    {
        $order = $this->paidOrder();
        $refund = $this->pendingRefund($order);

        Livewire::actingAs($this->admin())->test(AdminRefunds::class)
            ->assertSee($order->order_number)
            ->call('markRefunded', $refund->id);

        $refund->refresh();
        $this->assertSame(Transaction::STATUS_RELEASED, $refund->status);
        $this->assertNotNull($refund->available_at);
    }

    public function test_non_refund_transaction_is_rejected(): void
    {
        $order = $this->paidOrder();
        $hold = $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->firstOrFail();

        Livewire::actingAs($this->admin())->test(AdminRefunds::class)->call('markRefunded', $hold->id);

        $this->assertSame(Transaction::STATUS_PENDING, $hold->fresh()->status);
        $this->assertNull($hold->fresh()->available_at);
    }

    public function test_marking_refunded_twice_is_a_noop(): void
    {
        $order = $this->paidOrder();
        $refund = $this->pendingRefund($order);

        $component = Livewire::actingAs($this->admin())->test(AdminRefunds::class);
        $component->call('markRefunded', $refund->id);
        $stamp = $refund->fresh()->available_at;

        $this->travel(5)->minutes();
        $component->call('markRefunded', $refund->id);

        $this->assertSame(Transaction::STATUS_RELEASED, $refund->fresh()->status);
        $this->assertTrue($stamp->equalTo($refund->fresh()->available_at));
    }

    public function test_non_admin_cannot_use_refunds(): void
    {
        $user = User::factory()->create(['is_buyer' => true]);
        $this->actingAs($user)->get(route('admin.refunds'))->assertForbidden();
    }
}

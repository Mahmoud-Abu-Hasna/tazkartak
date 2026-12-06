<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Naive-user edges not already pinned by CouponCheckoutTest / CheckoutEscrowTest. */
class CheckoutNaiveEdgesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
    }

    protected function listing(): Listing
    {
        return Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->first();
    }

    protected function buyer(): User
    {
        return User::factory()->create(['is_buyer' => true]);
    }

    protected function callbackUrl(Order $order): string
    {
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));

        return route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]);
    }

    public function test_coupon_below_minimum_spend_shows_a_clear_error_and_does_not_reprice(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        Coupon::create([
            'code' => 'BIGSPEND', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => true,
            'min_subtotal_minor' => (int) $listing->price_minor * (int) $listing->quantity + 1, // one minor unit short
        ]);

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id]);
        $total = $c->get('order')->total_minor;

        $c->set('coupon', 'bigspend')->call('applyCoupon')
            ->assertSet('couponError', __('checkout.coupon_min'));

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame($total, $order->total_minor);
        $this->assertNull($order->coupon_code);
    }

    public function test_coupon_exactly_at_the_minimum_spend_is_accepted(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        Coupon::create([
            'code' => 'EXACT', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => true,
            'min_subtotal_minor' => (int) $listing->price_minor * (int) $listing->quantity,
        ]);

        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('coupon', 'EXACT')->call('applyCoupon')->assertSet('couponError', null);

        $this->assertSame('EXACT', Order::where('buyer_id', $buyer->id)->firstOrFail()->coupon_code);
    }

    public function test_seller_opening_checkout_for_their_own_listing_gets_no_order(): void
    {
        $listing = $this->listing();
        $seller = User::findOrFail($listing->seller_id);

        Livewire::actingAs($seller)->test(Checkout::class, ['listing' => $listing->id])->assertRedirect();

        $this->assertSame(0, Order::where('buyer_id', $seller->id)->count());
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    public function test_reopening_checkout_reuses_the_same_order(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();

        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id]);
        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id]);
        app(OrderService::class)->reserve($listing, $buyer);

        $this->assertSame(1, Order::where('buyer_id', $buyer->id)->count());
    }

    public function test_double_clicking_pay_never_creates_a_second_order_or_a_double_charge(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'mada');
        $c->call('pay');
        $c->call('pay'); // impatient second click

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(1, Order::where('buyer_id', $buyer->id)->count());

        // Whatever number of attempts were recorded, none is "paid" and no money moved yet.
        $this->assertSame(0, Payment::where('order_id', $order->id)->where('status', Payment::STATUS_PAID)->count());
        $this->assertSame(0, $order->transactions()->count());

        // The buyer returns from the gateway (and refreshes the return page): exactly one escrow hold.
        $this->actingAs($buyer)->get($this->callbackUrl($order));
        $this->actingAs($buyer)->get($this->callbackUrl($order));

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->count());
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_REFUND)->count(), 'a refreshed return page must not refund a legitimate payment');
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('status', Payment::STATUS_PAID)->count());
    }

    public function test_a_second_buyer_cannot_reserve_while_the_first_holds_the_seat(): void
    {
        $listing = $this->listing();
        Livewire::actingAs($this->buyer())->test(Checkout::class, ['listing' => $listing->id]);

        $second = $this->buyer();
        Livewire::actingAs($second)->test(Checkout::class, ['listing' => $listing->id])->assertRedirect();

        $this->assertSame(0, Order::where('buyer_id', $second->id)->count());
    }
}

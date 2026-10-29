<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CouponCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function acceptedListing(): Listing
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

    public function test_price_breakdown_applies_the_discount_to_the_net(): void
    {
        // 2 × 100.00, 10.00 off, 5% fee, 15% VAT.
        $bd = OrderService::priceBreakdown(10000, 2, 1500, 1000);

        $this->assertSame(20000, $bd['subtotal']);
        $this->assertSame(1000, $bd['discount']);
        $net = 20000 - 1000;
        $fee = intdiv($net * 500, 10000);
        $this->assertSame($fee, $bd['service_fee']);
        $this->assertSame(intdiv($fee * 1500, 10000), $bd['vat']);
        $this->assertSame($net + $bd['service_fee'] + $bd['vat'], $bd['total']);
    }

    public function test_coupon_discount_and_validity_rules(): void
    {
        $percent = Coupon::findByCode('welcome10'); // case-insensitive
        $this->assertNotNull($percent);
        $this->assertSame(5000, $percent->discountFor(50000, 'SAR')); // 10%

        $fixed = Coupon::findByCode('TAZ50');
        $this->assertSame(5000, $fixed->discountFor(20000, 'SAR'));   // flat 50.00
        $this->assertSame(0, $fixed->discountFor(10000, 'SAR'));      // below min subtotal
        $this->assertSame(0, $fixed->discountFor(20000, 'AED'));      // wrong currency

        // Discount can never exceed the subtotal.
        $big = Coupon::create(['code' => 'BIG', 'type' => Coupon::TYPE_FIXED, 'value' => 999999, 'currency' => 'SAR', 'is_active' => true]);
        $this->assertSame(1000, $big->discountFor(1000, 'SAR'));
    }

    public function test_applying_a_coupon_reprices_the_order_server_side(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();

        $component = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('coupon', 'WELCOME10')
            ->call('applyCoupon')
            ->assertSet('couponError', null);

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $subtotal = (int) $listing->price_minor * (int) $listing->quantity;
        $expected = OrderService::priceBreakdown((int) $listing->price_minor, (int) $listing->quantity, (int) $listing->event->country->vat_bps, intdiv($subtotal, 10));

        $this->assertSame('WELCOME10', $order->coupon_code);
        $this->assertSame($subtotal, $order->subtotal_minor);          // ticket price unchanged
        $this->assertSame($expected['discount'], $order->discount_minor);
        $this->assertSame($expected['total'], $order->total_minor);     // buyer pays less
        $this->assertGreaterThan(0, $order->discount_minor);
    }

    public function test_invalid_coupon_sets_an_error_and_leaves_the_total_untouched(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();

        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('coupon', 'NOPE-123')
            ->call('applyCoupon')
            ->assertSet('couponError', __('checkout.coupon_not_found'));

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(0, $order->discount_minor);
        $this->assertNull($order->coupon_code);
    }

    public function test_removing_a_coupon_restores_the_full_total(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();

        $component = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('coupon', 'WELCOME10')->call('applyCoupon')
            ->call('removeCoupon')
            ->assertSet('coupon', '');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(0, $order->discount_minor);
        $this->assertNull($order->coupon_code);
    }

    public function test_discounted_order_still_reconciles_at_the_gateway_and_holds_full_subtotal(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        app(OrderService::class)->reprice($order, Coupon::findByCode('WELCOME10'));
        $order->refresh();
        $this->assertGreaterThan(0, $order->discount_minor);

        // Pay the DISCOUNTED total — the callback must still reconcile.
        $this->actingAs($buyer)->get($this->callbackUrl($order))
            ->assertRedirect(route('dashboard', ['tab' => 'orders']));

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);

        // Seller is still held the full ticket subtotal — the platform funds the coupon.
        $hold = $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->first();
        $this->assertSame($order->subtotal_minor, $hold->amount_minor);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid', 'amount_minor' => $order->total_minor]);
        $this->assertSame(1, Coupon::findByCode('WELCOME10')->redeemed_count);
    }
}

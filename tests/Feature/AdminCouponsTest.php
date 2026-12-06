<?php

namespace Tests\Feature;

use App\Livewire\Admin\Coupons as AdminCoupons;
use App\Livewire\Checkout;
use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCouponsTest extends TestCase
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

    public function test_non_admin_cannot_open_the_coupons_screen(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.coupons'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.coupons'))->assertOk();
    }

    public function test_admin_created_fixed_coupon_applies_at_checkout_then_disabling_blocks_it(): void
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->first();
        $currency = $listing->event->country->currency_code;

        Livewire::actingAs($this->admin())->test(AdminCoupons::class)
            ->call('create')
            ->set('code', ' admin5 ')
            ->set('type', 'fixed')
            ->set('value', '5.00')
            ->set('currency', $currency)
            ->call('save')
            ->assertHasNoErrors();

        $coupon = Coupon::where('code', 'ADMIN5')->firstOrFail();
        $this->assertSame(500, $coupon->value); // major -> minor (SAR/AED exponent 2)
        $this->assertSame($currency, $coupon->currency);
        $this->assertSame(0, $coupon->redeemed_count);

        $buyer = User::factory()->create(['is_buyer' => true]);
        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('coupon', 'admin5')->call('applyCoupon')->assertSet('couponError', null);
        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame('ADMIN5', $order->coupon_code);
        $this->assertSame(500, $order->discount_minor);

        // Disable it from the admin screen -> a fresh checkout is blocked.
        Livewire::actingAs($this->admin())->test(AdminCoupons::class)->call('toggleActive', $coupon->id);
        $this->assertFalse($coupon->fresh()->is_active);

        $other = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $listing->id)->firstOrFail();
        $buyer2 = User::factory()->create(['is_buyer' => true]);
        Livewire::actingAs($buyer2)->test(Checkout::class, ['listing' => $other->id])
            ->set('coupon', 'ADMIN5')->call('applyCoupon')
            ->assertSet('couponError', __('checkout.coupon_invalid'));
        $this->assertSame(0, Order::where('buyer_id', $buyer2->id)->firstOrFail()->discount_minor);
    }

    public function test_percent_coupon_validation_and_minor_units_for_min_subtotal(): void
    {
        $c = Livewire::actingAs($this->admin())->test(AdminCoupons::class)->call('create')
            ->set('code', 'BAD')->set('type', 'percent')->set('value', '150')
            ->call('save')->assertHasErrors(['value']);

        $c->set('value', '20')->set('min_subtotal', '100.50')->call('save')->assertHasErrors(['currency']);

        $c->set('currency', 'SAR')->call('save')->assertHasNoErrors();
        $coupon = Coupon::where('code', 'BAD')->firstOrFail();
        $this->assertSame(20, $coupon->value);
        $this->assertSame(10050, $coupon->min_subtotal_minor);
    }

    public function test_duplicate_code_and_bad_window_are_rejected_and_redeemed_count_is_untouched_on_edit(): void
    {
        $existing = Coupon::findByCode('WELCOME10');
        $existing->forceFill(['redeemed_count' => 7])->save();

        $c = Livewire::actingAs($this->admin())->test(AdminCoupons::class)->call('create')
            ->set('code', 'welcome10')->set('value', '5')->call('save')->assertHasErrors(['code']);

        $c->call('cancel')->call('edit', $existing->id)
            ->set('max_redemptions', '50')
            ->set('starts_at', '2030-02-01T10:00')->set('expires_at', '2030-01-01T10:00')
            ->call('save')->assertHasErrors(['expires_at']);

        $c->set('expires_at', '2030-03-01T10:00')->call('save')->assertHasNoErrors();
        $fresh = $existing->fresh();
        $this->assertSame(7, $fresh->redeemed_count);
        $this->assertSame(50, $fresh->max_redemptions);
    }

    public function test_major_minor_conversion_respects_currency_exponent(): void
    {
        $this->assertSame(1250, AdminCoupons::majorToMinor('12.5', 'SAR'));
        $this->assertSame(12500, AdminCoupons::majorToMinor('12.5', 'KWD'));
        $this->assertNull(AdminCoupons::majorToMinor('12.555', 'SAR'));
        $this->assertSame('12.500', AdminCoupons::minorToMajor(12500, 'KWD'));
        $this->assertSame('0.05', AdminCoupons::minorToMajor(5, 'SAR'));
    }
}

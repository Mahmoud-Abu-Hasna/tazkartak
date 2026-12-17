<?php

namespace Tests\Feature;

use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\Disputes;
use App\Livewire\Admin\Events;
use App\Livewire\Admin\Geography;
use App\Livewire\Admin\Listings;
use App\Livewire\Admin\ManualPayments;
use App\Livewire\Admin\Orders;
use App\Livewire\Admin\PaymentMethods;
use App\Livewire\Admin\Places;
use App\Livewire\Admin\Refunds;
use App\Livewire\Admin\Users;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Venue;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Locks in P1.5: every mutating admin action is refused (403) without its manage-* permission. */
class AdminActionGatingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function staff(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('staff');

        return $u;
    }

    protected function superAdmin(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('super_admin');

        return $u;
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

    public function test_staff_cannot_toggle_user_flag(): void
    {
        $target = User::factory()->create(['is_buyer' => true]);

        Livewire::actingAs($this->staff())->test(Users::class)
            ->call('toggleFlag', $target->id, 'is_buyer')->assertForbidden();
        Livewire::actingAs($this->staff())->test(Users::class)
            ->call('toggleStatus', $target->id)->assertForbidden();

        $this->assertTrue((bool) $target->fresh()->is_buyer);
        $this->assertSame('active', $target->fresh()->status);
    }

    public function test_staff_cannot_release_payout_or_flag_double_use(): void
    {
        $order = $this->paidOrder();
        $status = $order->status;
        $txCount = Transaction::count();

        Livewire::actingAs($this->staff())->test(Orders::class)
            ->call('releasePayout', $order->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Orders::class)
            ->call('flagDoubleUse', $order->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Orders::class)
            ->call('confirmAttendance', $order->id)->assertForbidden();

        $this->assertSame($status, $order->fresh()->status);
        $this->assertSame($txCount, Transaction::count());
    }

    public function test_staff_cannot_mark_refunded(): void
    {
        $order = $this->paidOrder();
        $refund = Transaction::create([
            'order_id' => $order->id, 'user_id' => $order->buyer_id,
            'type' => Transaction::TYPE_REFUND, 'amount_minor' => $order->total_minor,
            'currency' => $order->currency, 'status' => Transaction::STATUS_PENDING,
            'meta' => ['reason' => 'unfulfilled_listing'],
        ]);

        Livewire::actingAs($this->staff())->test(Refunds::class)
            ->call('markRefunded', $refund->id)->assertForbidden();

        $this->assertSame(Transaction::STATUS_PENDING, $refund->fresh()->status);
    }

    public function test_staff_cannot_confirm_or_reject_manual_payment_or_resolve_issue(): void
    {
        $order = $this->paidOrder();
        $payment = $order->payments()->firstOrFail();
        $paymentStatus = $payment->status;
        $orderStatus = $order->status;

        Livewire::actingAs($this->staff())->test(ManualPayments::class)
            ->call('confirm', $payment->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(ManualPayments::class)
            ->call('reject', $payment->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Disputes::class)
            ->call('resolveIssue', $order->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Disputes::class)
            ->call('markCollected', $order->id)->assertForbidden();

        $this->assertSame($paymentStatus, $payment->fresh()->status);
        $this->assertSame($orderStatus, $order->fresh()->status);
    }

    public function test_staff_cannot_save_payment_method_config(): void
    {
        $country = Country::firstOrFail();
        $method = PaymentMethod::firstOrFail();
        $before = $country->paymentMethods()->get()->map->pivot->toArray();

        Livewire::actingAs($this->staff())->test(PaymentMethods::class)
            ->call('saveConfig', $country->id, $method->id)->assertForbidden();

        $this->assertEquals($before, $country->fresh()->paymentMethods()->get()->map->pivot->toArray());
    }

    public function test_staff_cannot_accept_or_reject_listing(): void
    {
        $listing = Listing::first();
        $listing->forceFill(['status' => Listing::STATUS_PENDING])->save();

        Livewire::actingAs($this->staff())->test(Listings::class)
            ->call('accept', $listing->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Listings::class)
            ->call('startReject', $listing->id)->set('rejectReason', 'nope')->call('reject')->assertForbidden();

        $this->assertSame(Listing::STATUS_PENDING, $listing->fresh()->status);
    }

    public function test_staff_cannot_cancel_event_or_save_event(): void
    {
        $event = Event::firstOrFail();

        Livewire::actingAs($this->staff())->test(Events::class)
            ->call('confirmCancelEvent', $event->id)
            ->call('cancelEvent')->assertForbidden();
        Livewire::actingAs($this->staff())->test(Events::class)
            ->call('save')->assertForbidden();

        $this->assertFalse($event->fresh()->isCancelled());
    }

    public function test_staff_cannot_create_or_toggle_coupons(): void
    {
        $coupon = Coupon::first();
        $active = $coupon ? (bool) $coupon->is_active : null;
        $count = Coupon::count();

        Livewire::actingAs($this->staff())->test(Coupons::class)
            ->set('code', 'STAFF10')->set('type', 'percent')->set('value', '10')
            ->call('save')->assertForbidden();
        if ($coupon) {
            Livewire::actingAs($this->staff())->test(Coupons::class)
                ->call('toggleActive', $coupon->id)->assertForbidden();
            $this->assertSame($active, (bool) $coupon->fresh()->is_active);
        }

        $this->assertSame($count, Coupon::count());
    }

    public function test_staff_cannot_toggle_country_or_add_venue(): void
    {
        $country = Country::firstOrFail();
        $active = (bool) $country->is_active;
        $venues = Venue::count();
        $city = \App\Models\City::firstOrFail();

        Livewire::actingAs($this->staff())->test(Geography::class)
            ->call('toggleCountryActive', $country->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(Places::class)
            ->set('newVenue.city_id', $city->id)
            ->set('newVenue.name_ar', 'ملعب')->set('newVenue.name_en', 'Arena X')
            ->call('addVenue')->assertForbidden();

        $this->assertSame($active, (bool) $country->fresh()->is_active);
        $this->assertSame($venues, Venue::count());
    }

    public function test_staff_cannot_mark_contact_message_handled(): void
    {
        $msg = ContactMessage::create([
            'name' => 'A', 'email' => 'a@example.com', 'subject' => 'other',
            'message' => 'Hello there, this is a test message.', 'reference' => 'TZ-GATE-1',
            'status' => ContactMessage::STATUS_NEW,
        ]);

        Livewire::actingAs($this->staff())->test(ContactMessages::class)
            ->call('markHandled', $msg->id)->assertForbidden();

        $this->assertFalse((bool) $msg->fresh()->is_handled);
    }

    public function test_super_admin_can_mark_handled_and_accept_listing(): void
    {
        $admin = $this->superAdmin();

        $msg = ContactMessage::create([
            'name' => 'A', 'email' => 'a@example.com', 'subject' => 'other',
            'message' => 'Hello there, this is a test message.', 'reference' => 'TZ-GATE-2',
            'status' => ContactMessage::STATUS_NEW,
        ]);
        Livewire::actingAs($admin)->test(ContactMessages::class)->call('markHandled', $msg->id)->assertOk();
        $this->assertTrue((bool) $msg->fresh()->is_handled);

        $listing = Listing::first();
        $listing->forceFill(['status' => Listing::STATUS_PENDING])->save();
        Livewire::actingAs($admin)->test(Listings::class)->call('accept', $listing->id)->assertOk();
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    /** A custom role holding manage-staff (but not super_admin). */
    protected function staffManager(): User
    {
        $role = Role::findOrCreate('staff_manager', 'web');
        $role->syncPermissions(Permission::whereIn('name', ['view-users', 'manage-staff'])->get());
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole($role);

        return $u;
    }

    public function test_non_super_admin_cannot_touch_a_super_admin_target(): void
    {
        $target = $this->superAdmin();

        Livewire::actingAs($this->staffManager())->test(Users::class)
            ->call('toggleFlag', $target->id, 'is_admin')->assertForbidden();
        Livewire::actingAs($this->staffManager())->test(Users::class)
            ->call('toggleFlag', $target->id, 'is_buyer')->assertForbidden();
        Livewire::actingAs($this->staffManager())->test(Users::class)
            ->call('toggleStatus', $target->id)->assertForbidden();

        $fresh = $target->fresh();
        $this->assertTrue((bool) $fresh->is_admin);
        $this->assertSame('active', $fresh->status);
        $this->assertTrue($fresh->hasRole('super_admin'));
    }

    public function test_demoting_an_admin_strips_all_roles(): void
    {
        // P2.5 subset rule: the target's privileges must be within the actor's (view-users here).
        $target = User::factory()->create(['is_admin' => true]);
        $target->givePermissionTo('view-users');
        $target->assignRole(Role::findOrCreate('users_viewer', 'web'));

        Livewire::actingAs($this->staffManager())->test(Users::class)
            ->call('toggleFlag', $target->id, 'is_admin')->assertOk();

        $fresh = $target->fresh();
        $this->assertFalse((bool) $fresh->is_admin);
        $this->assertCount(0, $fresh->roles);
    }

    public function test_seeded_admin_holds_super_admin_role(): void
    {
        // Covers the no-lockout guarantee: the seeded admin is never left role-less.
        // (The assign_super_admin_to_existing_admins migration is idempotent and runs before
        // factories exist under RefreshDatabase, so it cannot be exercised meaningfully here.)
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->assertTrue($admin->hasRole('super_admin'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }
}

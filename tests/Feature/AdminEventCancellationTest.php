<?php

namespace Tests\Feature;

use App\Livewire\Admin\Events as AdminEvents;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Refunds as AdminRefunds;
use App\Livewire\Category;
use App\Models\User;
use App\Services\Payments\PaymentResult;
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

        // The default seed includes showcase demo data (orders, payments, ledger, enquiries);
        // this test asserts exact counts/totals, so start from an empty transactional slate.
        \Illuminate\Support\Facades\DB::table('transactions')->delete();
        \Illuminate\Support\Facades\DB::table('payments')->delete();
        \Illuminate\Support\Facades\DB::table('order_items')->delete();
        \Illuminate\Support\Facades\DB::table('orders')->delete();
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

    // ── Hardening (security/code review) ─────────────────────────────────────

    protected function cancelEventRow(): void
    {
        Event::whereKey($this->event->id)->update(['cancelled_at' => now()]);
    }

    public function test_auto_attend_confirm_and_release_all_refuse_a_cancelled_event(): void
    {
        $escrow = app(EscrowService::class);
        $order = $this->paid();
        Event::whereKey($this->event->id)->update(['starts_at' => now()->subDays(30), 'cancelled_at' => now()]);

        $this->assertFalse($escrow->autoConfirmAttendance($order->fresh()));
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);

        try {
            $escrow->confirmAttendance($order->fresh());
            $this->fail('confirmAttendance must refuse a cancelled event');
        } catch (\DomainException) {
            $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        }

        // A stray attended order on a cancelled event is never paid out.
        Order::whereKey($order->id)->update(['status' => Order::STATUS_ATTENDED]);
        Transaction::where('order_id', $order->id)->where('type', Transaction::TYPE_ESCROW_HOLD)
            ->update(['available_at' => now()->subDay()]);
        $this->expectException(\DomainException::class);
        try {
            $escrow->releasePayout($order->fresh());
        } finally {
            $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);
            $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_PAYOUT)->count());
        }
    }

    public function test_cancellation_voids_the_fee_row_and_ledger_nets_to_zero(): void
    {
        $order = $this->paid();
        $this->assertGreaterThan(0, $order->transactions()->where('type', Transaction::TYPE_FEE)->sole()->amount_minor);

        $this->cancelViaUi();

        $fee = $order->transactions()->where('type', Transaction::TYPE_FEE)->sole();
        $this->assertSame(Transaction::STATUS_VOID, $fee->status);

        // Non-void inflow rows (fee + hold) are zero; the only live row is the refund of the full total.
        $live = $order->transactions()->where('status', '!=', Transaction::STATUS_VOID)->get();
        $this->assertSame([Transaction::TYPE_REFUND], $live->pluck('type')->all());
        $this->assertSame($order->total_minor, $live->sum('amount_minor'));
        $this->assertSame($order->service_fee_minor + $order->vat_minor + $order->subtotal_minor, $order->total_minor);
    }

    public function test_dashboard_fee_total_excludes_voided_fee(): void
    {
        $kept = $this->paid();
        $cancelled = $this->paid();
        $cur = $kept->currency;

        $escrow = app(EscrowService::class);
        $escrow->refundForCancelledEvent($cancelled->fresh());

        $keptFee = $kept->transactions()->where('type', Transaction::TYPE_FEE)->sole()->amount_minor;
        $fees = Livewire::actingAs($this->admin())->test(AdminDashboard::class)->viewData('money')['fees'];

        $this->assertSame($keptFee, $fees[$cur]->minor);
    }

    public function test_pending_review_manual_payment_leaves_a_pending_refund_on_cancel(): void
    {
        $order = $this->reserved();
        Payment::create([
            'order_id' => $order->id, 'gateway' => 'manual', 'amount_minor' => $order->total_minor,
            'currency' => $order->currency, 'status' => Payment::STATUS_PENDING_REVIEW,
        ]);

        $this->cancelViaUi();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $refund = $order->transactions()->where('type', Transaction::TYPE_REFUND)->sole();
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame($order->buyer_id, $refund->user_id);
        $this->assertTrue($refund->meta['manual']);
        $this->assertSame(Payment::STATUS_FAILED, $order->payments()->sole()->status);
    }

    public function test_partial_failure_still_closes_the_storefront_and_rerun_finishes(): void
    {
        $first = $this->paid();
        $second = $this->paid();

        $this->partialMock(EscrowService::class, function ($m) {
            $m->shouldReceive('refundForCancelledEvent')->once()->andThrow(new \RuntimeException('boom'));
            $m->shouldReceive('refundForCancelledEvent')->passthru();
        });

        $this->cancelViaUi();

        $this->assertTrue($this->event->fresh()->isCancelled()); // storefront closed despite the failure
        $this->assertSame(0, Event::published()->whereKey($this->event->id)->count());
        $this->assertSame(1, Order::whereIn('id', [$first->id, $second->id])->where('status', Order::STATUS_REFUNDED)->count());

        // Re-run (real service) completes the remainder.
        $this->app->instance(EscrowService::class, new EscrowService);
        $this->cancelViaUi();

        $this->assertSame(2, Order::whereIn('id', [$first->id, $second->id])->where('status', Order::STATUS_REFUNDED)->count());
        $this->assertSame(1, Transaction::where('order_id', $first->id)->where('type', Transaction::TYPE_REFUND)->count());
        $this->assertSame(1, Transaction::where('order_id', $second->id)->where('type', Transaction::TYPE_REFUND)->count());
    }

    public function test_stale_pending_order_that_flipped_to_paid_is_still_refunded(): void
    {
        $order = $this->paid();
        $stale = $order->fresh();
        $stale->status = Order::STATUS_PENDING; // in-memory copy is stale

        $this->assertTrue(app(EscrowService::class)->refundForCancelledEvent($stale));
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertFalse(app(EscrowService::class)->cancelUnpaidForCancelledEvent($stale));
    }

    public function test_capture_settling_on_cancelled_event_order_records_a_refund_not_a_payout(): void
    {
        $order = $this->reserved();
        $this->cancelViaUi();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        // Late gateway capture hits the callback for the now-cancelled order.
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($order->buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        $refund = $order->transactions()->where('type', Transaction::TYPE_REFUND)->sole();
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame(0, $order->transactions()->whereIn('type', [Transaction::TYPE_ESCROW_HOLD, Transaction::TYPE_PAYOUT])->count());
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_capture_racing_the_cancel_after_status_check_still_records_a_refund(): void
    {
        // Callback saw the order pending, then the cancel closed it before holdOnPayment's lock.
        $order = $this->reserved();
        $result = new PaymentResult(true, 'RACE-1', $order->total_minor, $order->currency, []);
        $this->cancelViaUi();

        $escrow = app(EscrowService::class);
        try {
            $escrow->holdOnPayment($order, $result, 'fake');
            $this->fail('holdOnPayment must refuse a closed order');
        } catch (\DomainException) {
            $escrow->refundUnfulfilled($order, $result, 'fake'); // what the callback's catch does
        }

        $refund = $order->transactions()->where('type', Transaction::TYPE_REFUND)->sole();
        $this->assertSame(Transaction::STATUS_PENDING, $refund->status);
        $this->assertSame($order->total_minor, $refund->amount_minor);
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->count());

        // Idempotent per gateway reference.
        $escrow->refundUnfulfilled($order, $result, 'fake');
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_REFUND)->count());
    }

    public function test_capture_on_withdrawn_listing_with_pending_order_records_a_refund(): void
    {
        $order = $this->reserved();
        $order->items()->firstOrFail()->listing->withdraw();
        $result = new PaymentResult(true, 'RACE-2', $order->total_minor, $order->currency, []);

        $escrow = app(EscrowService::class);
        try {
            $escrow->holdOnPayment($order, $result, 'fake');
            $this->fail('markSold must throw for a withdrawn listing');
        } catch (\DomainException) {
            $escrow->refundUnfulfilled($order, $result, 'fake');
        }

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_REFUND)->where('status', Transaction::STATUS_PENDING)->count());
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->count());
    }

    public function test_released_and_disputed_orders_are_reported_to_the_admin(): void
    {
        $released = $this->paid();
        Order::whereKey($released->id)->update(['status' => Order::STATUS_RELEASED]);
        $disputed = $this->paid();
        app(EscrowService::class)->flagDoubleUse($disputed);

        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->call('confirmCancelEvent', $this->event->id)
            ->call('cancelEvent')
            ->assertSee('1 '.'طلب مُحرَّر، 1 طلب متنازع عليه'); // ar request locale: ':released … :disputed …'
    }

    public function test_cancelling_property_is_locked_against_client_writes(): void
    {
        $order = $this->paid();

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($this->admin())->test(AdminEvents::class)
            ->set('cancellingEventId', $this->event->id);
    }

    public function test_cancelled_event_club_is_hidden_from_category_club_list(): void
    {
        $base = Event::where('status', 'published')->whereNotNull('team_a_en')->firstOrFail();
        $event = $base->replicate();
        $event->forceFill([
            'slug' => 'zeta-omega-'.uniqid(), 'team_a_en' => 'Zeta FC', 'team_a_ar' => 'زيتا',
            'team_b_en' => 'Omega FC', 'team_b_ar' => 'أوميغا',
        ])->save();
        $this->app->make(\App\Services\CountryContext::class)->setCountry($event->country->code);

        $clubs = fn () => Livewire::test(Category::class, ['slug' => $event->category->slug])->viewData('clubs')->pluck('en');

        $this->assertTrue($clubs()->contains('Zeta FC'));

        $event->markCancelled();
        $this->assertFalse($clubs()->contains('Zeta FC'));
        $this->assertFalse($clubs()->contains('Omega FC'));
    }

    public function test_mark_refunded_stamps_the_acting_admin_in_meta(): void
    {
        $order = $this->paid();
        $this->cancelViaUi();
        $refund = $order->transactions()->where('type', Transaction::TYPE_REFUND)->sole();
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(AdminRefunds::class)->call('markRefunded', $refund->id);

        $refund->refresh();
        $this->assertSame(Transaction::STATUS_RELEASED, $refund->status);
        $this->assertSame($admin->id, $refund->meta['refunded_by']);
        $this->assertNotEmpty($refund->meta['refunded_at']);
        $this->assertSame('event_cancelled', $refund->meta['reason']); // merged, not clobbered
    }
}

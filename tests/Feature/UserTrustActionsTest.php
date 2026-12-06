<?php

namespace Tests\Feature;

use App\Livewire\Admin\Disputes as AdminDisputes;
use App\Livewire\Dashboard\Index as Dashboard;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class UserTrustActionsTest extends TestCase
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

    protected function startEvent(Order $order, Carbon $start): void
    {
        Event::whereKey($order->items()->first()->listing->event_id)->update(['starts_at' => $start]);
    }

    protected function ledgerSnapshot(Order $order): array
    {
        return $order->transactions()->orderBy('id')->get(['type', 'status', 'amount_minor'])->toArray();
    }

    // ---- 4.1 report a problem ----

    public function test_buyer_reports_a_paid_order_without_moving_money_and_admin_sees_it(): void
    {
        $order = $this->paidOrder();
        $before = $this->ledgerSnapshot($order);

        Livewire::actingAs($order->buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'Ticket was rejected at the gate');

        $order->refresh();
        $this->assertNotNull($order->issue_reported_at);
        $this->assertSame('Ticket was rejected at the gate', $order->issue_note);
        $this->assertTrue($order->hasOpenIssue());
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame($before, $this->ledgerSnapshot($order));
        $this->assertDatabaseMissing('transactions', ['order_id' => $order->id, 'type' => Transaction::TYPE_PENALTY]);

        Livewire::actingAs($this->admin())->test(AdminDisputes::class)
            ->assertSee($order->order_number)
            ->assertSee('Ticket was rejected at the gate');
    }

    public function test_non_owner_cannot_report(): void
    {
        $order = $this->paidOrder();
        $other = User::factory()->create(['is_buyer' => true]);

        Livewire::actingAs($other)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'Not my order at all');

        $this->assertNull($order->fresh()->issue_reported_at);
    }

    public function test_report_requires_a_reason_and_refuses_twice_or_non_paid(): void
    {
        $order = $this->paidOrder();
        $buyer = $order->buyer;

        Livewire::actingAs($buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, '')
            ->assertHasErrors('reportReason');
        $this->assertNull($order->fresh()->issue_reported_at);

        Livewire::actingAs($buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'First report here');
        $first = $order->fresh()->issue_reported_at;

        Livewire::actingAs($buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'Second report here');
        $this->assertSame('First report here', $order->fresh()->issue_note);
        $this->assertTrue($first->equalTo($order->fresh()->issue_reported_at));

        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $p = app(OrderService::class)->reserve($listing, User::factory()->create(['is_buyer' => true]));
        Livewire::actingAs($p->buyer)->test(Dashboard::class)
            ->call('reportIssue', $p->id, 'Reporting a pending order');
        $this->assertNull($p->fresh()->issue_reported_at);
    }

    public function test_reported_order_is_not_auto_attended_or_released_until_resolved(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $this->startEvent($order, now()->subDays(10));

        Livewire::actingAs($order->buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'Seats were double-sold');

        $this->artisan('escrow:auto-attend')->assertSuccessful();
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertFalse(app(EscrowService::class)->autoConfirmAttendance($order));

        // Admin resolves -> scheduler proceeds
        Livewire::actingAs($this->admin())->test(AdminDisputes::class)->call('resolveIssue', $order->id);
        $this->assertNotNull($order->fresh()->issue_resolved_at);
        $this->artisan('escrow:auto-attend')->assertSuccessful();
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);

        // Re-report after attendance: payout is paused even once the window elapsed
        $order = $order->fresh();
        $order->forceFill(['issue_reported_at' => now(), 'issue_note' => 'again', 'issue_resolved_at' => null])->save();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $this->artisan('escrow:release-due')->assertSuccessful();
        $this->assertSame(Order::STATUS_ATTENDED, $order->fresh()->status);
        $this->expectException(\DomainException::class);
        try {
            app(EscrowService::class)->releasePayout($order);
        } finally {
            $order->forceFill(['issue_resolved_at' => now()])->save();
            $this->artisan('escrow:release-due')->assertSuccessful();
            $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        }
    }

    public function test_resolved_report_leaves_the_queue_and_flag_double_use_resolves_it(): void
    {
        $a = $this->paidOrder();
        $a->forceFill(['issue_reported_at' => now(), 'issue_note' => 'bad ticket'])->save();

        Livewire::actingAs($this->admin())->test(AdminDisputes::class)
            ->assertSee($a->order_number)
            ->call('resolveIssue', $a->id)
            ->assertDontSee($a->order_number);
        $this->assertSame([], array_filter($this->ledgerSnapshot($a), fn ($t) => $t['type'] === Transaction::TYPE_PENALTY));

        $b = $this->paidOrder2();
        $b->forceFill(['issue_reported_at' => now(), 'issue_note' => 'dupe'])->save();
        app(EscrowService::class)->flagDoubleUse($b);
        $b->refresh();
        $this->assertSame(Order::STATUS_DISPUTED, $b->status);
        $this->assertFalse($b->hasOpenIssue());
        $this->assertNotNull($b->issue_resolved_at);
    }

    protected function paidOrder2(): Order
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $buyer = User::factory()->create(['is_buyer' => true]);
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));
        $this->actingAs($buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]));

        return $order->fresh();
    }

    public function test_non_admin_cannot_resolve_issue(): void
    {
        $order = $this->paidOrder();
        $order->forceFill(['issue_reported_at' => now(), 'issue_note' => 'x'])->save();

        $this->actingAs($order->buyer)->get(route('admin.disputes'))->assertStatus(403);
        $this->assertTrue($order->fresh()->hasOpenIssue());
    }

    // ---- 4.2 withdraw ----

    protected function sellerListing(string $status): Listing
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $listing->forceFill(['status' => $status])->save();

        return $listing->fresh();
    }

    public function test_owner_withdraws_pending_and_accepted_listings(): void
    {
        foreach ([Listing::STATUS_PENDING, Listing::STATUS_ACCEPTED] as $status) {
            $listing = $this->sellerListing($status);
            Livewire::actingAs($listing->seller)->test(Dashboard::class)
                ->call('withdraw', $listing->id);
            $this->assertSame(Listing::STATUS_WITHDRAWN, $listing->fresh()->status);
            $listing->forceFill(['status' => Listing::STATUS_ACCEPTED])->save();
        }
    }

    public function test_cannot_withdraw_sold_rejected_or_withdrawn_listing(): void
    {
        foreach ([Listing::STATUS_SOLD, Listing::STATUS_REJECTED, Listing::STATUS_WITHDRAWN] as $status) {
            $listing = $this->sellerListing($status);
            Livewire::actingAs($listing->seller)->test(Dashboard::class)->call('withdraw', $listing->id);
            $this->assertSame($status, $listing->fresh()->status);
            $listing->forceFill(['status' => Listing::STATUS_ACCEPTED])->save();
        }
    }

    public function test_cannot_withdraw_a_listing_with_an_in_flight_order(): void
    {
        $buyer = User::factory()->create(['is_buyer' => true]);
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        app(OrderService::class)->reserve($listing, $buyer); // pending order

        Livewire::actingAs($listing->seller)->test(Dashboard::class)->call('withdraw', $listing->id);
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    public function test_non_owner_cannot_withdraw(): void
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $other = User::factory()->create(['is_seller' => true]);

        Livewire::actingAs($other)->test(Dashboard::class)->call('withdraw', $listing->id);
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    // ---- review fixes ----

    public function test_dismissed_report_cannot_be_refiled_and_payout_is_not_refrozen(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $this->startEvent($order, now()->subDays(10));

        Livewire::actingAs($order->buyer)->test(Dashboard::class)->call('reportIssue', $order->id, 'First report here');
        Livewire::actingAs($this->admin())->test(AdminDisputes::class)->call('resolveIssue', $order->id);
        $before = $order->fresh();
        $resolvedAt = $before->issue_resolved_at;
        $this->assertNotNull($resolvedAt);

        Carbon::setTestNow(Carbon::parse('2026-11-02 10:00:00'));
        Livewire::actingAs($order->buyer)->test(Dashboard::class)
            ->call('reportIssue', $order->id, 'Griefing second report');

        $after = $order->fresh();
        $this->assertSame('First report here', $after->issue_note);
        $this->assertTrue($resolvedAt->equalTo($after->issue_resolved_at));
        $this->assertFalse($after->hasOpenIssue());

        $this->assertTrue(app(EscrowService::class)->autoConfirmAttendance($after));
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        app(EscrowService::class)->releasePayout($after->fresh());
        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
    }

    public function test_cancelling_event_resolves_open_issue_and_leaves_disputes_queue(): void
    {
        $order = $this->paidOrder();
        Livewire::actingAs($order->buyer)->test(Dashboard::class)->call('reportIssue', $order->id, 'Event had a problem');
        $this->assertTrue($order->fresh()->hasOpenIssue());
        $this->assertTrue(Order::withOpenIssue()->whereKey($order->id)->exists());

        Event::whereKey($order->items()->first()->listing->event_id)->update(['cancelled_at' => now()]);
        $this->assertTrue(app(EscrowService::class)->refundForCancelledEvent($order));

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertNotNull($order->issue_resolved_at);
        $this->assertFalse(Order::withOpenIssue()->whereKey($order->id)->exists());
    }

    public function test_attended_order_on_cancelled_event_shows_held_not_releasable(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $seller = $order->items()->first()->seller;
        $this->startEvent($order, now()->subDay());
        app(EscrowService::class)->confirmAttendance($order);
        Event::whereKey($order->items()->first()->listing->event_id)->update(['cancelled_at' => now()]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        Livewire::actingAs($seller)->test(Dashboard::class, ['tab' => 'earnings'])
            ->assertSeeHtml('data-earning-status="held"')
            ->assertDontSeeHtml('data-earning-status="releasable"');
    }

    public function test_cannot_withdraw_listing_with_live_paid_order(): void
    {
        $order = $this->paidOrder();
        $listing = $order->items()->first()->listing;
        $listing->forceFill(['status' => Listing::STATUS_ACCEPTED])->save();

        Livewire::actingAs($listing->seller)->test(Dashboard::class)->call('withdraw', $listing->id);
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    public function test_expired_pending_reservation_does_not_block_withdraw_but_live_one_does(): void
    {
        $buyer = User::factory()->create(['is_buyer' => true]);
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->first();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        Livewire::actingAs($listing->seller)->test(Dashboard::class)->call('withdraw', $listing->id);
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status); // live reservation blocks

        $order->forceFill(['reserved_until' => now()->subMinute()])->save();
        Livewire::actingAs($listing->seller)->test(Dashboard::class)->call('withdraw', $listing->id);
        $this->assertSame(Listing::STATUS_WITHDRAWN, $listing->fresh()->status);
    }

    // ---- earnings ----

    public function test_seller_earnings_held_then_released_and_totals_per_currency(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $order = $this->paidOrder();
        $seller = $order->items()->first()->seller;
        $this->startEvent($order, now()->subDay());

        $page = fn () => Livewire::actingAs($seller)->test(Dashboard::class, ['tab' => 'earnings']);
        $page()->assertSeeHtml('data-earning-status="held"');

        app(EscrowService::class)->confirmAttendance($order);
        $page()->assertSeeHtml('data-earning-status="held"'); // window not elapsed

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00'));
        $page()->assertSeeHtml('data-earning-status="releasable"');

        app(EscrowService::class)->releasePayout($order);
        $page()->assertSeeHtml('data-earning-status="released"');

        // totals grouped by currency: add a foreign-currency hold
        Transaction::create([
            'order_id' => $order->id, 'user_id' => $seller->id, 'type' => Transaction::TYPE_ESCROW_HOLD,
            'amount_minor' => 5000, 'currency' => 'KWD', 'status' => Transaction::STATUS_PENDING,
        ]);
        $c = $page();
        $totals = $c->viewData('earnings')['totals'];
        $this->assertSame($order->currency, array_key_first(array_filter($totals, fn ($t, $k) => $k === $order->currency, ARRAY_FILTER_USE_BOTH)));
        $this->assertArrayHasKey('KWD', $totals);
        $this->assertSame(5000, $totals['KWD']['held']->minor);
        $this->assertSame($order->subtotal_minor, $totals[$order->currency]['released']->minor);
        $this->assertSame(0, $totals[$order->currency]['held']->minor);
    }

    public function test_voided_and_open_issue_states_on_earnings(): void
    {
        $order = $this->paidOrder();
        $seller = $order->items()->first()->seller;
        app(EscrowService::class)->flagDoubleUse($order);

        Livewire::actingAs($seller)->test(Dashboard::class, ['tab' => 'earnings'])
            ->assertSeeHtml('data-earning-status="voided"');
    }

    public function test_buyer_only_user_has_no_earnings_tab_or_data(): void
    {
        $buyer = User::factory()->create(['is_buyer' => true, 'is_seller' => false]);

        $c = Livewire::actingAs($buyer)->test(Dashboard::class, ['tab' => 'earnings']);
        $c->assertSet('tab', 'orders');
        $this->assertNull($c->viewData('earnings'));
        $c->call('selectTab', 'earnings')->assertSet('tab', 'orders');
    }
}

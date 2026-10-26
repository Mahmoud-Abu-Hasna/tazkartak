<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Escrow\EscrowService;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutEscrowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('tickets');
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

    public function test_amounts_are_computed_server_side(): void
    {
        $listing = $this->acceptedListing();
        $order = app(OrderService::class)->reserve($listing, $this->buyer());

        $subtotal = $listing->price_minor * $listing->quantity;
        $feeBps = (int) config('app.service_fee_bps');
        $fee = intdiv($subtotal * $feeBps, 10000);
        $vat = intdiv($fee * (int) $listing->event->country->vat_bps, 10000);

        $this->assertSame($subtotal, $order->subtotal_minor);
        $this->assertSame($fee, $order->service_fee_minor);
        $this->assertSame($vat, $order->vat_minor);
        $this->assertSame($subtotal + $fee + $vat, $order->total_minor);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }

    public function test_you_cannot_buy_your_own_listing(): void
    {
        $listing = $this->acceptedListing();
        $seller = User::find($listing->seller_id);

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing, $seller);
    }

    public function test_paid_callback_holds_funds_in_escrow_and_sells_the_listing(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        $this->actingAs($buyer)->get($this->callbackUrl($order))
            ->assertRedirect(route('dashboard', ['tab' => 'orders']));

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(Listing::STATUS_SOLD, $listing->fresh()->status);

        $hold = $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->first();
        $this->assertNotNull($hold);
        $this->assertSame($order->subtotal_minor, $hold->amount_minor);
        $this->assertSame((int) $listing->seller_id, (int) $hold->user_id);
        $this->assertSame(Transaction::STATUS_PENDING, $hold->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid']);
    }

    public function test_tampered_callback_signature_is_rejected(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        $this->actingAs($buyer)->get(route('checkout.callback', ['order' => $order->id, 'ref' => 'FAKE-x', 'sig' => 'bad']))
            ->assertRedirect();

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_callback_rejects_amount_mismatch_from_gateway(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        // Gateway says success but for the wrong amount → must NOT settle.
        $this->app->bind(PaymentGateway::class, fn () => new class implements PaymentGateway {
            public function initiate(Order $order, string $methodCode): \App\Services\Payments\PaymentIntent
            {
                return new \App\Services\Payments\PaymentIntent('X', '/');
            }

            public function verify(Order $order, array $payload): PaymentResult
            {
                return new PaymentResult(true, 'X', $order->total_minor - 1, $order->currency);
            }
        });

        $this->actingAs($buyer)->get($this->callbackUrl($order));

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_callback_is_owner_gated(): void
    {
        $listing = $this->acceptedListing();
        $order = app(OrderService::class)->reserve($listing, $this->buyer());

        $this->actingAs($this->buyer())->get($this->callbackUrl($order))->assertForbidden();
    }

    public function test_payout_only_releases_after_attendance_and_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00')); // Sunday
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $this->actingAs($buyer)->get($this->callbackUrl($order));
        $order->refresh();
        \App\Models\Event::whereKey($listing->event_id)->update(['starts_at' => now()->subDay()]);

        $escrow = app(EscrowService::class);

        // Not attended yet → cannot release.
        try {
            $escrow->releasePayout($order);
            $this->fail('released before attendance');
        } catch (\DomainException) {
            $this->assertTrue(true);
        }

        $escrow->confirmAttendance($order);
        $order->refresh();
        $this->assertSame(Order::STATUS_ATTENDED, $order->status);

        // Window not elapsed → still blocked.
        $this->expectException(\DomainException::class);
        $escrow->releasePayout($order);
    }

    public function test_payout_releases_once_window_elapsed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00'));
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $this->actingAs($buyer)->get($this->callbackUrl($order));
        $order->refresh();
        \App\Models\Event::whereKey($listing->event_id)->update(['starts_at' => now()->subDay()]);

        $escrow = app(EscrowService::class);
        $escrow->confirmAttendance($order);

        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00')); // well past the window
        $escrow->releasePayout($order->fresh());

        $this->assertSame(Order::STATUS_RELEASED, $order->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'type' => Transaction::TYPE_PAYOUT,
            'amount_minor' => $order->subtotal_minor,
            'status' => Transaction::STATUS_RELEASED,
        ]);
        Carbon::setTestNow();
    }

    public function test_double_use_flags_a_120_percent_penalty(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $this->actingAs($buyer)->get($this->callbackUrl($order));
        $order->refresh();

        $penalty = app(EscrowService::class)->flagDoubleUse($order);

        $this->assertSame(Transaction::TYPE_PENALTY, $penalty->type);
        $this->assertSame(intdiv($order->subtotal_minor * 12000, 10000), $penalty->amount_minor);
        $this->assertSame((int) $listing->seller_id, (int) $penalty->user_id);
        // The held funds are voided so nothing can be paid out.
        $this->assertSame(Transaction::STATUS_VOID, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->first()->status);
        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);
    }

    public function test_double_use_flag_is_idempotent_and_guarded(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $escrow = app(EscrowService::class);

        // Not allowed before payment.
        try {
            $escrow->flagDoubleUse($order);
            $this->fail('flagged a pending order');
        } catch (\DomainException) {
            $this->assertTrue(true);
        }

        $this->actingAs($buyer)->get($this->callbackUrl($order));
        $order->refresh();

        $first = $escrow->flagDoubleUse($order);
        $second = $escrow->flagDoubleUse($order->fresh());

        $this->assertSame($first->id, $second->id); // idempotent — one penalty
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_PENALTY)->count());
    }

    public function test_cannot_reserve_a_listing_another_buyer_is_holding(): void
    {
        $listing = $this->acceptedListing();
        app(OrderService::class)->reserve($listing, $this->buyer());

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing, $this->buyer());
    }

    public function test_attendance_cannot_be_confirmed_before_the_event(): void
    {
        $listing = $this->acceptedListing();
        \App\Models\Event::whereKey($listing->event_id)->update(['starts_at' => now()->addMonth()]);
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $this->actingAs($buyer)->get($this->callbackUrl($order));

        $this->expectException(\DomainException::class);
        app(EscrowService::class)->confirmAttendance($order->fresh());
    }

    public function test_paid_order_is_refunded_when_listing_cannot_be_fulfilled(): void
    {
        $listing = $this->acceptedListing();
        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);

        // The listing is withdrawn after reservation but before the gateway returns.
        $listing->withdraw();

        $this->actingAs($buyer)->get($this->callbackUrl($order));

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'type' => Transaction::TYPE_REFUND]);
        $this->assertSame(0, $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->count());
    }

    public function test_ticket_pdf_download_is_ownership_gated(): void
    {
        $listing = $this->acceptedListing();
        $listing->update(['pdf_path' => 'event-'.$listing->event_id.'/t.pdf']);
        Storage::disk('tickets')->put($listing->pdf_path, '%PDF-1.4');

        $buyer = $this->buyer();
        $order = app(OrderService::class)->reserve($listing, $buyer);
        $this->actingAs($buyer)->get($this->callbackUrl($order)); // pays → buyer now entitled

        $this->actingAs($buyer)->get(route('tickets.download', $listing->id))->assertOk();
        $this->actingAs(User::find($listing->seller_id))->get(route('tickets.download', $listing->id))->assertOk();
        $this->actingAs($this->buyer())->get(route('tickets.download', $listing->id))->assertForbidden();
    }
}

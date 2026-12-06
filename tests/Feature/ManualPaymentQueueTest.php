<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManualPayments;
use App\Livewire\Checkout;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Checkout\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Gaps beyond ManualPaymentTest: seat hold/free semantics, terminal-state no-ops, proof validation, mixed-mode guard. */
class ManualPaymentQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('payment_proofs');
        Storage::fake('tickets');
        Storage::fake('public');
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

    protected function buyer(): User
    {
        return User::factory()->create(['is_buyer' => true]);
    }

    protected function listing(): Listing
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->first();

        foreach (['bank_transfer', 'whatsapp'] as $code) {
            $listing->event->country->paymentMethods()->syncWithoutDetaching([
                PaymentMethod::where('code', $code)->value('id') => [
                    'is_active' => true, 'sort_order' => 9,
                    'config' => json_encode([
                        'bank_name' => 'Test Bank', 'account_name' => 'Tazkartak', 'iban' => 'SA0380000000608010167519',
                        'whatsapp_number' => '+966500000000',
                    ]),
                ],
            ]);
        }

        return $listing;
    }

    protected function submitBank(User $buyer, Listing $listing): Order
    {
        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'bank_transfer')
            ->set('proof', UploadedFile::fake()->image('proof.png'))
            ->call('pay')
            ->assertRedirect();

        return Order::where('buyer_id', $buyer->id)->firstOrFail();
    }

    public function test_a_submitted_manual_payment_holds_the_seat_against_other_buyers(): void
    {
        Carbon::setTestNow('2026-12-06 10:00:00');
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);

        $this->assertTrue($order->fresh()->reserved_until->isFuture());
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing->fresh(), $this->buyer());
    }

    public function test_a_whatsapp_submission_also_holds_the_seat(): void
    {
        $listing = $this->listing();
        Livewire::actingAs($this->buyer())->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'whatsapp')->set('whatsappConfirmed', true)->call('pay')->assertRedirect();

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing->fresh(), $this->buyer());
    }

    public function test_rejecting_frees_the_seat_and_the_buyers_pending_slot(): void
    {
        config(['app.manual_payment_max_pending' => 1]);
        $listing = $this->listing();
        $buyer = $this->buyer();
        $order = $this->submitBank($buyer, $listing);
        $payment = $order->payments()->firstOrFail();

        Livewire::actingAs($this->admin())->test(ManualPayments::class)->call('reject', $payment->id);

        // Seat is free for a different buyer ...
        $other = app(OrderService::class)->reserve($listing->fresh(), $this->buyer());
        $this->assertSame(Order::STATUS_PENDING, $other->status);

        // ... and the rejected buyer's cap slot is free again (cap = 1): they can submit afresh.
        $second = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $listing->id)
            ->whereHas('event', fn ($q) => $q->where('country_id', $listing->event->country_id))->firstOrFail();
        $this->submitBank($buyer, $second);
        $this->assertSame(1, Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count());
    }

    public function test_confirm_after_reject_and_reject_after_confirm_are_no_ops(): void
    {
        $rejected = $this->submitBank($this->buyer(), $this->listing());
        $rejectedPayment = $rejected->payments()->firstOrFail();
        $ui = fn () => Livewire::actingAs($this->admin())->test(ManualPayments::class);
        $ui()->call('reject', $rejectedPayment->id);
        $ui()->call('confirm', $rejectedPayment->id);

        $this->assertSame(Order::STATUS_CANCELLED, $rejected->fresh()->status);
        $this->assertSame(Payment::STATUS_FAILED, $rejectedPayment->fresh()->status);
        $this->assertSame(0, $rejected->transactions()->count());

        $second = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $rejected->items()->value('listing_id'))
            ->whereHas('event', fn ($q) => $q->where('country_id', $this->listing()->event->country_id))->firstOrFail();
        $confirmed = $this->submitBank($this->buyer(), $second);
        $confirmedPayment = $confirmed->payments()->firstOrFail();
        $ui()->call('confirm', $confirmedPayment->id);
        $ui()->call('reject', $confirmedPayment->id);

        $this->assertSame(Order::STATUS_PAID, $confirmed->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $confirmedPayment->fresh()->status);
        $this->assertSame(1, $confirmed->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->count());
        $this->assertSame(Listing::STATUS_SOLD, $second->fresh()->status);
    }

    public function test_proof_must_be_a_small_image_and_is_stored_privately(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])->set('methodCode', 'bank_transfer');

        $c->set('proof', UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'))->call('pay')->assertHasErrors('proof');
        $c->set('proof', UploadedFile::fake()->image('big.png')->size(5000))->call('pay')->assertHasErrors('proof');
        $this->assertSame(0, Payment::count());
        $this->assertSame([], Storage::disk('payment_proofs')->allFiles());

        $c->set('proof', UploadedFile::fake()->image('ok.png'))->call('pay')->assertRedirect();
        $payment = Payment::firstOrFail();
        Storage::disk('payment_proofs')->assertExists($payment->proof_path);
        $this->assertSame([], Storage::disk('public')->allFiles()); // never on a public disk
    }

    public function test_a_stale_online_checkout_page_cannot_charge_once_a_manual_payment_is_pending(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();

        $stale = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id]);
        $this->submitBank($buyer, $listing); // second tab submits the bank transfer on the same order

        $stale->set('methodCode', 'mada')->call('pay')->assertRedirect(route('dashboard', ['tab' => 'orders']));

        $this->assertSame(0, Payment::where('status', Payment::STATUS_INITIATED)->count());
        $this->assertSame(1, Payment::count());
    }

    public function test_the_pending_cap_counts_whatsapp_submissions_too(): void
    {
        config(['app.manual_payment_max_pending' => 1]);
        $buyer = $this->buyer();
        $first = $this->listing();
        $this->submitBank($buyer, $first);

        $second = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $first->id)
            ->whereHas('event', fn ($q) => $q->where('country_id', $first->event->country_id))->firstOrFail();

        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $second->id])
            ->set('methodCode', 'whatsapp')->set('whatsappConfirmed', true)->call('pay');

        $this->assertSame(1, Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count());
    }
}

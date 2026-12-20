<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManualPayments;
use App\Livewire\Admin\PaymentMethods;
use App\Livewire\Checkout;
use App\Models\Coupon;
use App\Models\Listing;
use App\Services\Checkout\OrderService;
use Database\Seeders\CountrySeeder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
        Storage::fake('payment_proofs');
        Storage::fake('tickets');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    protected function buyer(): User
    {
        return User::factory()->create(['is_buyer' => true]);
    }

    /** Enable the manual methods (with config) for the listing's country. */
    protected function listing(): Listing
    {
        $listing = Listing::where('status', Listing::STATUS_ACCEPTED)->with('event.country')->first();
        $country = $listing->event->country;

        foreach (['bank_transfer', 'whatsapp'] as $code) {
            $country->paymentMethods()->syncWithoutDetaching([
                PaymentMethod::where('code', $code)->value('id') => [
                    'is_active' => true, 'sort_order' => 9,
                    'config' => json_encode([
                        'bank_name' => 'Test Bank', 'account_name' => 'Tazkartak', 'iban' => 'SA0380000000608010167519',
                        'whatsapp_number' => '+966500000000', 'instructions_en' => 'Pay and upload proof.',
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

    public function test_payment_methods_page_renders_and_saves_manual_config(): void
    {
        $listing = $this->listing();
        $country = $listing->event->country;
        $bank = PaymentMethod::where('code', 'bank_transfer')->firstOrFail();

        $this->assertTrue($bank->is_manual);
        $this->actingAs($this->admin())->get('/admin/payment-methods')->assertOk();

        Livewire::actingAs($this->admin())->test(PaymentMethods::class)
            ->set("config.{$country->id}.{$bank->id}.iban", 'SA111')
            ->call('saveConfig', $country->id, $bank->id)
            ->assertHasNoErrors();

        $this->assertSame('SA111', $country->fresh()->paymentMethodConfig('bank_transfer')['iban']);
    }

    public function test_bank_transfer_creates_pending_review_payment_with_proof_and_no_escrow(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $order = $this->submitBank($buyer, $listing);

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(Payment::STATUS_PENDING_REVIEW, $payment->status);
        $this->assertSame('manual_bank', $payment->gateway);
        $this->assertSame($order->total_minor, $payment->amount_minor);
        $this->assertSame($order->currency, $payment->currency);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('payment_proofs')->assertExists($payment->proof_path);
        $this->assertSame('bank_transfer', $order->payment_method_code);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(0, Transaction::where('order_id', $order->id)->count());
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    public function test_png_proof_is_stored_optimized_on_private_disk(): void
    {
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);
        $payment = $order->payments()->firstOrFail();

        $expected = app(\App\Services\Images\ImageOptimizer::class)->supportsWebp() ? 'webp' : 'jpg';
        $this->assertStringStartsWith('order-'.$order->id.'/', $payment->proof_path);
        $this->assertSame($expected, pathinfo($payment->proof_path, PATHINFO_EXTENSION));
        Storage::disk('payment_proofs')->assertExists($payment->proof_path);
        $this->assertCount(1, Storage::disk('payment_proofs')->allFiles());
        $this->assertNotSame('public', config('filesystems.disks.payment_proofs.visibility'));
        $this->assertSame(
            $expected === 'webp' ? 'RIFF' : "\xFF\xD8",
            substr(Storage::disk('payment_proofs')->get($payment->proof_path), 0, $expected === 'webp' ? 4 : 2)
        );
    }

    public function test_bank_transfer_requires_proof(): void
    {
        $listing = $this->listing();

        Livewire::actingAs($this->buyer())->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'bank_transfer')
            ->call('pay')
            ->assertHasErrors('proof');
    }

    public function test_whatsapp_requires_confirmation_and_creates_pending_review_payment(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();

        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'whatsapp')
            ->call('pay')
            ->assertHasErrors('whatsappConfirmed');
        $c->set('whatsappConfirmed', true)->call('pay')->assertRedirect();

        $payment = Order::where('buyer_id', $buyer->id)->firstOrFail()->payments()->firstOrFail();
        $this->assertSame(Payment::STATUS_PENDING_REVIEW, $payment->status);
        $this->assertSame('manual_whatsapp', $payment->gateway);
        $this->assertNull($payment->proof_path);
    }

    public function test_admin_confirm_places_funds_in_escrow_atomically_and_is_idempotent(): void
    {
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);
        $payment = $order->payments()->firstOrFail();

        Livewire::actingAs($this->admin())->test(ManualPayments::class)
            ->assertSee($order->order_number)
            ->call('confirm', $payment->id);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(1, $order->payments()->count());
        $this->assertSame(Listing::STATUS_SOLD, $listing->fresh()->status);

        $hold = $order->transactions()->where('type', Transaction::TYPE_ESCROW_HOLD)->firstOrFail();
        $this->assertSame($order->subtotal_minor, $hold->amount_minor);
        $this->assertSame(Transaction::STATUS_PENDING, $hold->status);
        $this->assertSame(1, $order->transactions()->where('type', Transaction::TYPE_FEE)->count());

        // Idempotent: confirming again changes nothing.
        app(EscrowService::class)->confirmManualPayment($order, $payment, $this->admin()->id);
        $this->assertSame(2, $order->transactions()->count());

        // The 120% double-use path still works on a manually-confirmed order.
        $penalty = app(EscrowService::class)->flagDoubleUse($order);
        $this->assertSame(intdiv($order->subtotal_minor * 12000, 10000), $penalty->amount_minor);
    }

    public function test_admin_reject_moves_no_money(): void
    {
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);
        $payment = $order->payments()->firstOrFail();

        Livewire::actingAs($this->admin())->test(ManualPayments::class)
            ->set("notes.{$payment->id}", 'No transfer found')
            ->call('reject', $payment->id);

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->count());
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);
    }

    public function test_proof_route_is_ownership_gated(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $order = $this->submitBank($buyer, $listing);
        $payment = $order->payments()->firstOrFail();
        $url = route('payments.proof', $payment);

        $this->actingAs($this->buyer())->get($url)->assertForbidden();
        $this->actingAs($buyer)->get($url)->assertOk();
        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_manual_payments_page_is_admin_only(): void
    {
        $this->actingAs($this->buyer())->get('/admin/manual-payments')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/manual-payments')->assertOk();
    }

    protected function callbackUrl(Order $order): string
    {
        $ref = 'FAKE-'.$order->order_number;
        $sig = hash_hmac('sha256', implode('|', [$order->id, $ref, $order->total_minor, $order->currency]), (string) config('app.key'));

        return route('checkout.callback', ['order' => $order->id, 'ref' => $ref, 'sig' => $sig]);
    }

    public function test_coupon_is_counted_once_inside_confirm_and_not_on_repeat(): void
    {
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);
        $coupon = Coupon::create([
            'code' => 'ONCE', 'type' => 'fixed', 'value' => 100, 'currency' => $order->currency, 'is_active' => true,
        ]);
        $order->forceFill(['coupon_code' => 'ONCE'])->save();
        $payment = $order->payments()->firstOrFail();
        $escrow = app(EscrowService::class);

        $this->assertTrue($escrow->confirmManualPayment($order, $payment, $this->admin()->id));
        $this->assertFalse($escrow->confirmManualPayment($order, $payment, $this->admin()->id));
        $this->assertSame(1, (int) $coupon->fresh()->redeemed_count);
    }

    public function test_per_buyer_pending_cap_is_enforced(): void
    {
        config(['app.manual_payment_max_pending' => 1]);
        $buyer = $this->buyer();
        $first = $this->listing();
        $this->submitBank($buyer, $first);

        $second = Listing::where('status', Listing::STATUS_ACCEPTED)->where('id', '!=', $first->id)
            ->whereHas('event', fn ($q) => $q->where('country_id', $first->event->country_id))->first();
        $this->assertNotNull($second);

        Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $second->id])
            ->set('methodCode', 'bank_transfer')
            ->set('proof', UploadedFile::fake()->image('p.png'))
            ->call('pay');

        $this->assertSame(1, Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count());
    }

    public function test_lapsed_pending_review_blocks_re_reserving_same_listing(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $order = $this->submitBank($buyer, $listing);
        $order->forceFill(['reserved_until' => now()->subMinute()])->save();

        $this->expectException(\DomainException::class);
        app(OrderService::class)->reserve($listing, $buyer);
    }

    public function test_submit_rechecks_expiry_under_lock(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id])
            ->set('methodCode', 'bank_transfer')
            ->set('proof', UploadedFile::fake()->image('p.png'));
        Order::where('buyer_id', $buyer->id)->update(['reserved_until' => now()->subMinute()]);

        // Bypass the (stale-snapshot) pre-check by refreshing the component's order view of the hold.
        $c->call('pay');

        $this->assertSame(0, Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count());
    }

    public function test_expire_command_frees_stale_hold_and_moves_no_money(): void
    {
        $listing = $this->listing();
        $order = $this->submitBank($this->buyer(), $listing);
        $payment = $order->payments()->firstOrFail();

        // Within grace: untouched.
        $order->forceFill(['reserved_until' => now()->subMinutes(5)])->save();
        $this->artisan('payments:expire-manual')->assertSuccessful();
        $this->assertSame(Payment::STATUS_PENDING_REVIEW, $payment->fresh()->status);

        $order->forceFill(['reserved_until' => now()->subHours(3)])->save();
        $this->artisan('payments:expire-manual')->assertSuccessful();
        $this->artisan('payments:expire-manual')->assertSuccessful(); // idempotent

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(0, $order->transactions()->count());
        $this->assertSame(Listing::STATUS_ACCEPTED, $listing->fresh()->status);

        // Listing is reservable again by another buyer.
        $new = app(OrderService::class)->reserve($listing, $this->buyer());
        $this->assertSame(Order::STATUS_PENDING, $new->status);
    }

    public function test_manual_submit_blocked_while_online_attempt_in_flight(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $c = Livewire::actingAs($buyer)->test(Checkout::class, ['listing' => $listing->id]);
        Order::where('buyer_id', $buyer->id)->firstOrFail()->payments()->create([
            'gateway' => 'fake', 'gateway_reference' => 'X', 'method_code' => 'mada', 'amount_minor' => 1,
            'currency' => 'SAR', 'status' => Payment::STATUS_INITIATED,
        ]);

        $c->set('methodCode', 'bank_transfer')->set('proof', UploadedFile::fake()->image('p.png'))->call('pay');

        $this->assertSame(0, Payment::where('status', Payment::STATUS_PENDING_REVIEW)->count());
    }

    public function test_online_capture_after_manual_confirm_records_pending_refund_once(): void
    {
        $listing = $this->listing();
        $buyer = $this->buyer();
        $order = $this->submitBank($buyer, $listing);
        app(EscrowService::class)->confirmManualPayment($order, $order->payments()->firstOrFail(), $this->admin()->id);
        $order->refresh();

        $this->actingAs($buyer)->get($this->callbackUrl($order))->assertRedirect();
        $this->actingAs($buyer)->get($this->callbackUrl($order))->assertRedirect();

        $refunds = $order->transactions()->where('type', Transaction::TYPE_REFUND)->get();
        $this->assertCount(1, $refunds);
        $this->assertSame(Transaction::STATUS_PENDING, $refunds[0]->status);
        $this->assertSame($order->total_minor, $refunds[0]->amount_minor);
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_admin_component_rejects_a_non_admin_identity(): void
    {
        $order = $this->submitBank($this->buyer(), $this->listing());
        $payment = $order->payments()->firstOrFail();

        Livewire::actingAs($this->buyer())->test(ManualPayments::class)->assertForbidden();
        $this->assertSame(Payment::STATUS_PENDING_REVIEW, $payment->fresh()->status);
    }

    public function test_reseed_keeps_manual_methods_and_config(): void
    {
        $country = $this->listing()->event->country;
        $this->seed(CountrySeeder::class);

        $this->assertSame('SA0380000000608010167519', $country->fresh()->paymentMethodConfig('bank_transfer')['iban']);
    }
}

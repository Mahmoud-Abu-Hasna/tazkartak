<?php

namespace App\Livewire;

use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Checkout\OrderService;
use App\Services\Images\ImageOptimizer;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Checkout extends Component
{
    use WithFileUploads;

    public Order $order;

    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public ?string $methodCode = null;

    /** Manual-payment inputs: bank-transfer proof image; WhatsApp "I will pay" confirmation. */
    public $proof = null;
    public bool $whatsappConfirmed = false;

    /** Discount-code input and the last validation message (if any). */
    public string $coupon = '';
    public ?string $couponError = null;

    /** Per-request memos (protected: not serialized by Livewire). */
    protected $methodsCache = null;
    protected array $manualConfigCache = [];

    public function mount(string $listing, OrderService $orders): void
    {
        $listingModel = Listing::with('event.country')->findOrFail($listing);

        try {
            $this->order = $orders->reserve($listingModel, Auth::user());
        } catch (\DomainException $e) {
            session()->flash('checkout_error', __($e->getMessage() === OrderService::EVENT_PASSED ? 'checkout.event_passed' : 'checkout.unavailable'));
            $this->redirectRoute('events.show', ['slug' => $listingModel->event->slug], navigate: true);

            return;
        }

        // A manual payment already submitted for this order → nothing more to do here.
        if ($this->hasPendingReview()) {
            session()->flash('status', __('checkout.manual_submitted'));
            $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);

            return;
        }

        $this->name = Auth::user()->name;
        $this->phone = (string) Auth::user()->phone;
        $this->email = (string) Auth::user()->email;
        $this->methodCode = $this->methods()->first()?->code;
        $this->coupon = (string) $this->order->coupon_code;
    }

    /** Guard: the order must still be this buyer's live, un-expired hold. */
    protected function liveOrder(): bool
    {
        abort_if($this->order->buyer_id !== Auth::id(), 403);

        return $this->order->status === Order::STATUS_PENDING
            && ! $this->order->reserved_until->isPast()
            && ! $this->hasPendingReview(); // coupons are locked once a manual payment is submitted
    }

    protected function hasPendingReview(): bool
    {
        return $this->order->payments()->where('status', Payment::STATUS_PENDING_REVIEW)->exists();
    }

    /** Validate and apply a discount code; amounts are recomputed server-side. */
    public function applyCoupon(OrderService $orders): void
    {
        $this->couponError = null;

        if (! $this->liveOrder()) {
            return;
        }

        $code = trim($this->coupon);

        if ($code === '') {
            $this->couponError = __('checkout.coupon_required');

            return;
        }

        $coupon = Coupon::findByCode($code);

        if (! $coupon) {
            $this->couponError = __('checkout.coupon_not_found');

            return;
        }

        if ($reason = $coupon->reasonInvalidFor((int) $this->order->subtotal_minor, $this->order->currency)) {
            $this->couponError = __($reason);

            return;
        }

        $orders->reprice($this->order, $coupon);
        $this->order = $this->order->fresh();
        $this->coupon = (string) $this->order->coupon_code;
    }

    public function removeCoupon(OrderService $orders): void
    {
        if (! $this->liveOrder()) {
            return;
        }

        $orders->reprice($this->order, null);
        $this->order = $this->order->fresh();
        $this->coupon = '';
        $this->couponError = null;
    }

    /** Payment methods active for the order's country (never a hardcoded list). */
    public function methods()
    {
        // Memoized per request (render + validation + selection all read it).
        return $this->methodsCache ??= $this->order->country
            ? $this->order->country->activePaymentMethods()->get()
            : collect();
    }

    /** The currently selected ACTIVE method for the order's country (null if none/invalid). */
    public function selectedMethod(): ?PaymentMethod
    {
        return $this->methods()->firstWhere('code', $this->methodCode);
    }

    /** Per-country details (pivot config) for the selected manual method. */
    protected function manualConfig(?PaymentMethod $method): array
    {
        if (! $method?->is_manual || ! $this->order->country) {
            return [];
        }

        return $this->manualConfigCache[$method->code] ??= $this->order->country->paymentMethodConfig($method->code);
    }

    /** wa.me deep link for the WhatsApp method (digits only from the configured number). */
    protected function whatsappUrl(array $config): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($config['whatsapp_number'] ?? ''));

        if ($digits === '') {
            return null;
        }

        $text = __('checkout.whatsapp_message', [
            'order' => $this->order->order_number,
            'amount' => $this->order->total()->format(app()->getLocale()),
        ]);

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    /**
     * Manual (offline) payment: record a PENDING_REVIEW payment for admin confirmation.
     * No escrow hold and no money state change happens here — only the admin can confirm.
     */
    protected function submitManual(PaymentMethod $method)
    {
        $config = $this->manualConfig($method);
        $isBank = $method->code === 'bank_transfer';

        // The country must have the method's details configured before a buyer can use it.
        $configured = $isBank ? trim((string) ($config['iban'] ?? '')) !== '' : $this->whatsappUrl($config) !== null;
        if (! $configured) {
            $this->addError('methodCode', __('checkout.manual_not_configured'));

            return null;
        }

        $this->validate($isBank
            ? ['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']]
            : [
                'whatsappConfirmed' => ['accepted'],
                'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ]);

        $path = null;
        if ($this->proof) {
            $dir = 'order-'.$this->order->id;
            try {
                // WebP when the server supports it, else the lightest JPG. Financial evidence: q>=85, no
                // responsive widths, only absurdly large uploads are capped. (A future admin poster upload
                // would call this same service with 'widths' => ImageOptimizer::DEFAULT_WIDTHS.)
                $path = app(ImageOptimizer::class)->storeOptimized($this->proof, 'payment_proofs', $dir, [
                    'quality' => 90,
                    'max_width' => 2400,
                ])['path'];
            } catch (\RuntimeException $e) {
                // Unreadable by GD: keep the original bytes rather than losing the evidence.
                $path = $this->proof->store($dir, 'payment_proofs');
            }
        }

        try {
            DB::transaction(function () use ($method, $isBank, $path) {
                $order = Order::whereKey($this->order->id)->lockForUpdate()->firstOrFail();

                // Serialise this buyer's submissions so the concurrent-cap can't be raced.
                User::whereKey($order->buyer_id)->lockForUpdate()->first();

                // A lapsed hold can't be accepted: someone else may have reserved the listing since.
                if ($order->status !== Order::STATUS_PENDING || $order->reserved_until->isPast()) {
                    throw new \DomainException('expired');
                }

                $listingId = $order->items()->value('listing_id');
                if (Listing::whereKey($listingId)->value('status') !== Listing::STATUS_ACCEPTED) {
                    throw new \DomainException('expired');
                }

                // Intentional atomic re-check under the lock (pay() also checks, but before the lock).
                if (Listing::with('event')->find($listingId)?->event?->checkoutWindowClosed()) {
                    throw new \DomainException(OrderService::EVENT_PASSED);
                }

                if ($order->payments()->where('status', Payment::STATUS_PENDING_REVIEW)->exists()) {
                    throw new \DomainException('already_pending');
                }

                // Mutual exclusion: an in-flight online attempt blocks a manual submission.
                if ($order->payments()->where('status', Payment::STATUS_INITIATED)->exists()) {
                    throw new \DomainException('online_in_flight');
                }

                $pending = Order::where('buyer_id', $order->buyer_id)
                    ->where('status', Order::STATUS_PENDING)
                    ->whereHas('payments', fn ($q) => $q->where('status', Payment::STATUS_PENDING_REVIEW))
                    ->count();
                if ($pending >= (int) config('app.manual_payment_max_pending')) {
                    throw new \DomainException('cap');
                }

                $order->payments()->create([
                    'gateway' => $isBank ? 'manual_bank' : 'manual_whatsapp',
                    'method_code' => $method->code,
                    // Always the server-side order total — never a client value.
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency,
                    'status' => Payment::STATUS_PENDING_REVIEW,
                    'proof_path' => $path,
                ]);

                // Keep the seat held while the admin reviews, so a second buyer can't take it.
                $order->forceFill([
                    'payment_method_code' => $method->code,
                    'reserved_until' => now()->addHours((int) config('app.manual_payment_hold_hours')),
                ])->save();
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('payment_proofs')->delete($path);
            }

            $key = $e instanceof \DomainException ? match ($e->getMessage()) {
                'expired' => 'checkout.expired',
                OrderService::EVENT_PASSED => 'checkout.event_passed',
                'cap' => 'checkout.manual_cap',
                'already_pending' => 'checkout.manual_already_pending',
                'online_in_flight' => 'checkout.online_in_flight',
                default => null,
            } : null;

            if ($key === null) {
                Log::error('Manual payment submission failed', ['order_id' => $this->order->id, 'error' => $e->getMessage()]);
                $key = 'checkout.manual_failed';
            }

            session()->flash('checkout_error', __($key));

            return $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);
        }

        session()->flash('status', __('checkout.manual_submitted'));

        return $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);
    }

    public function pay(PaymentGateway $gateway)
    {
        // The seat hold must still be valid.
        abort_if($this->order->buyer_id !== Auth::id(), 403);

        if ($this->order->status !== Order::STATUS_PENDING || $this->order->reserved_until->isPast()
            || $this->order->payments()->where('status', Payment::STATUS_PENDING_REVIEW)->exists()) {
            session()->flash('checkout_error', __('checkout.expired'));

            return $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);
        }

        // Stale page guard: refuse to charge once the event is past its grace window. A gateway
        // payment initiated within the grace may still settle via the callback after it closes —
        // intentional (refusing at settlement would force a refund).
        if ($this->order->items()->with('listing.event')->first()?->listing?->event?->checkoutWindowClosed()) {
            session()->flash('checkout_error', __('checkout.event_passed'));

            return $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['required', 'email'],
            'methodCode' => ['required', Rule::in($this->methods()->pluck('code'))],
        ]);

        $method = $this->selectedMethod();

        if ($method?->is_manual) {
            return $this->submitManual($method);
        }

        $intent = $gateway->initiate($this->order, $this->methodCode);

        // Record the initiated attempt with the gateway's reference so settlement can
        // bind the callback to THIS order and reject a reference used elsewhere.
        $this->order->payments()->create([
            'gateway' => config('services.payments.driver'),
            'gateway_reference' => $intent->reference,
            'method_code' => $this->methodCode,
            'amount_minor' => $this->order->total_minor,
            'currency' => $this->order->currency,
            'status' => Payment::STATUS_INITIATED,
        ]);

        return $this->redirect($intent->redirectUrl);
    }

    public function render()
    {
        $methods = $this->methods();
        $selected = $methods->firstWhere('code', $this->methodCode);
        $manualConfig = $this->manualConfig($selected);

        return view('livewire.checkout', [
            'item' => $this->order->items()->with('listing.sector', 'listing.event.venue.city')->first(),
            'methods' => $methods,
            'selected' => $selected,
            'manualConfig' => $manualConfig,
            'whatsappUrl' => $selected?->code === 'whatsapp' ? $this->whatsappUrl($manualConfig) : null,
        ])->title(__('checkout.title').' — '.__('layout.brand'))
            ->layoutData(['description' => __('seo.checkout')]);
    }
}

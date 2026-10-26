<?php

namespace App\Livewire;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Checkout\OrderService;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Checkout extends Component
{
    public Order $order;

    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public ?string $methodCode = null;

    public function mount(string $listing, OrderService $orders): void
    {
        $listingModel = Listing::with('event.country')->findOrFail($listing);

        try {
            $this->order = $orders->reserve($listingModel, Auth::user());
        } catch (\DomainException) {
            session()->flash('checkout_error', __('checkout.unavailable'));
            $this->redirectRoute('events.show', ['slug' => $listingModel->event->slug], navigate: true);

            return;
        }

        $this->name = Auth::user()->name;
        $this->phone = (string) Auth::user()->phone;
        $this->email = (string) Auth::user()->email;
        $this->methodCode = $this->methods()->first()?->code;
    }

    /** Payment methods active for the order's country (never a hardcoded list). */
    public function methods()
    {
        return $this->order->country
            ? $this->order->country->activePaymentMethods()->get()
            : collect();
    }

    public function pay(PaymentGateway $gateway)
    {
        // The seat hold must still be valid.
        abort_if($this->order->buyer_id !== Auth::id(), 403);

        if ($this->order->status !== Order::STATUS_PENDING || $this->order->reserved_until->isPast()) {
            session()->flash('checkout_error', __('checkout.expired'));

            return $this->redirectRoute('dashboard', ['tab' => 'orders'], navigate: true);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['required', 'email'],
            'methodCode' => ['required', Rule::in($this->methods()->pluck('code'))],
        ]);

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
        return view('livewire.checkout', [
            'item' => $this->order->items()->with('listing.sector', 'listing.event.venue.city')->first(),
            'methods' => $this->methods(),
        ])->title(__('checkout.title').' — '.__('layout.brand'));
    }
}

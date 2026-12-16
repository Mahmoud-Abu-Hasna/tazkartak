<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Escrow\EscrowService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Admin queue of manual (bank-transfer / WhatsApp) payments awaiting confirmation. */
#[Layout('components.layouts.admin')]
class ManualPayments extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-manual-payments';

    /** Optional rejection note, keyed by payment id. */
    public array $notes = [];

    public function confirm(int $paymentId, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-manual-payments');
        $payment = Payment::with('order')->findOrFail($paymentId);
        $order = $payment->order;

        try {
            $transitioned = $escrow->confirmManualPayment($order, $payment, (int) Auth::id());
        } catch (\DomainException $e) {
            // Distinguish "listing can't be sold" (money was received → refund record) from a bad state.
            $stillReviewable = $payment->fresh()->status === Payment::STATUS_PENDING_REVIEW
                && $order->fresh()->status === Order::STATUS_PENDING;

            if ($stillReviewable && $this->amountMatches($order, $payment)) {
                Log::warning('Manual payment confirm failed; refunding', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
                $escrow->refundManualUnfulfilled($order, $payment, (int) Auth::id());
                session()->flash('admin_status', __('admin.manual_payments.unfulfilled'));
            } else {
                session()->flash('admin_error', __('admin.manual_payments.invalid'));
            }

            return;
        }

        // The coupon is counted inside the escrow transaction, only on a real transition.
        session()->flash($transitioned ? 'admin_status' : 'admin_error', $transitioned
            ? __('admin.manual_payments.confirmed')
            : __('admin.manual_payments.invalid'));
    }

    public function reject(int $paymentId, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-manual-payments');
        $payment = Payment::with('order')->findOrFail($paymentId);
        $note = trim((string) ($this->notes[$paymentId] ?? '')) ?: null;

        try {
            $escrow->rejectManualPayment($payment->order, $payment, (int) Auth::id(), $note);
        } catch (\DomainException) {
            session()->flash('admin_error', __('admin.manual_payments.invalid'));

            return;
        }

        session()->flash('admin_status', __('admin.manual_payments.rejected'));
    }

    private function amountMatches(Order $order, Payment $payment): bool
    {
        return (int) $payment->amount_minor === (int) $order->total_minor && $payment->currency === $order->currency;
    }

    public function render()
    {
        return view('livewire.admin.manual-payments', [
            'payments' => Payment::where('status', Payment::STATUS_PENDING_REVIEW)
                ->with(['order.buyer', 'order.items.listing.event'])
                ->oldest()
                ->get(),
        ])->title(__('admin.manual_payments.title'));
    }
}

<?php

namespace App\Services\Escrow;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\Payments\PaymentResult;
use App\Support\BusinessHours;
use Illuminate\Support\Facades\DB;

/**
 * Owns every money state-change. All writes are atomic with the order-state change,
 * all amounts are integer minor units computed server-side, and funds only ever move
 * to the seller after confirmed attendance + the payout window.
 */
class EscrowService
{
    /**
     * Settle a verified payment: mark the order paid, record the Payment, sell the
     * listing, and place the ticket value in escrow for the seller — all atomically.
     * The caller must have already reconciled $result against the order total.
     *
     * Throws if the listing can no longer be sold (withdrawn/already sold) so the
     * caller can trigger a refund (the buyer was already charged).
     */
    public function holdOnPayment(Order $order, PaymentResult $result, string $gateway): void
    {
        DB::transaction(function () use ($order, $result, $gateway) {
            // Re-read + lock inside the transaction so two callbacks can't both settle.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== Order::STATUS_PENDING) {
                return; // idempotent: already settled
            }

            $item = $order->items()->firstOrFail();

            // Guard against a racing second buyer / withdrawal: accepted → sold must
            // still be legal. markSold() throws (DomainException) otherwise.
            $listing = Listing::whereKey($item->listing_id)->lockForUpdate()->firstOrFail();
            $listing->markSold();

            $order->forceFill([
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
            ])->save();

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'gateway_reference' => $result->reference,
                'method_code' => $order->payments()->latest()->value('method_code'),
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Payment::STATUS_PAID,
                'raw_response' => $result->raw,
                'paid_at' => now(),
            ]);

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $item->seller_id,
                'type' => Transaction::TYPE_ESCROW_HOLD,
                'amount_minor' => $order->subtotal_minor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['listing_id' => $item->listing_id],
            ]);

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => null,
                'type' => Transaction::TYPE_FEE,
                'amount_minor' => $order->service_fee_minor + $order->vat_minor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_AVAILABLE,
            ]);
        });
    }

    /**
     * The buyer was charged but the order cannot be fulfilled (listing gone). Mark it
     * refunded and record the refund in the ledger so ops can reconcile with the gateway.
     */
    public function refundUnfulfilled(Order $order, PaymentResult $result, string $gateway): void
    {
        DB::transaction(function () use ($order, $result, $gateway) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== Order::STATUS_PENDING) {
                return;
            }

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'gateway_reference' => $result->reference,
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Payment::STATUS_REFUNDED,
                'raw_response' => $result->raw,
                'paid_at' => now(),
            ]);

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $order->buyer_id,
                'type' => Transaction::TYPE_REFUND,
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['reason' => 'unfulfilled_listing'],
            ]);

            $order->forceFill(['status' => Order::STATUS_REFUNDED])->save();
        });
    }

    /** Buyer/ops confirms attendance → start the payout window on the held funds. */
    public function confirmAttendance(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_PAID) {
                throw new \DomainException("Cannot confirm attendance from {$order->status}.");
            }

            // The event must actually have started before attendance can be confirmed.
            $notStarted = $order->items()->with('listing.event')->get()
                ->contains(fn ($it) => ($start = $it->listing?->event?->starts_at) && $start->isFuture());
            if ($notStarted) {
                throw new \DomainException('The event has not started yet.');
            }

            $availableAt = BusinessHours::add(now(), (int) config('app.payout_window_hours', 48));

            $order->forceFill([
                'status' => Order::STATUS_ATTENDED,
                'attended_confirmed_at' => now(),
            ])->save();

            $order->transactions()
                ->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->where('status', Transaction::STATUS_PENDING)
                ->update(['available_at' => $availableAt]);
        });
    }

    /** Release the held funds to the seller — only after attendance and the window. */
    public function releasePayout(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_ATTENDED) {
                throw new \DomainException('Payout requires confirmed attendance.');
            }

            $hold = $order->transactions()
                ->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->where('status', Transaction::STATUS_PENDING)
                ->lockForUpdate()
                ->firstOrFail();

            if ($hold->available_at === null || $hold->available_at->isFuture()) {
                throw new \DomainException('Payout window has not elapsed yet.');
            }

            $hold->forceFill(['status' => Transaction::STATUS_RELEASED])->save();

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $hold->user_id,
                'type' => Transaction::TYPE_PAYOUT,
                'amount_minor' => $hold->amount_minor,
                'currency' => $hold->currency,
                'status' => Transaction::STATUS_RELEASED,
                'available_at' => now(),
            ]);

            $order->forceFill([
                'status' => Order::STATUS_RELEASED,
                'payout_released_at' => now(),
            ])->save();
        });
    }

    /**
     * Flag a double-use: a 120% penalty on the ticket value against the seller, and
     * void the still-held payout. Idempotent and only from an active (paid/attended)
     * order — never after the payout has already been released.
     */
    public function flagDoubleUse(Order $order): Transaction
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            // Idempotent: one penalty per order (checked before the state guard so a
            // repeat call on an already-disputed order is a no-op, not an error).
            if ($existing = $order->transactions()->where('type', Transaction::TYPE_PENALTY)->first()) {
                return $existing;
            }

            if (! in_array($order->status, [Order::STATUS_PAID, Order::STATUS_ATTENDED], true)) {
                throw new \DomainException("Cannot flag double-use from {$order->status}.");
            }

            $item = $order->items()->firstOrFail();
            $penaltyBps = (int) config('app.double_use_penalty_bps', 12000);
            $penaltyMinor = intdiv($order->subtotal_minor * $penaltyBps, 10000);

            $order->transactions()
                ->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->where('status', Transaction::STATUS_PENDING)
                ->update(['status' => Transaction::STATUS_VOID]);

            $penalty = Transaction::create([
                'order_id' => $order->id,
                'user_id' => $item->seller_id,
                'type' => Transaction::TYPE_PENALTY,
                'amount_minor' => $penaltyMinor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['reason' => 'double_use', 'ticket_value_minor' => $order->subtotal_minor],
            ]);

            $order->forceFill(['status' => Order::STATUS_DISPUTED])->save();

            return $penalty;
        });
    }
}

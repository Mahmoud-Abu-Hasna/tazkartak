<?php

namespace App\Services\Escrow;

use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\Payments\PaymentResult;
use App\Support\BusinessHours;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            if (in_array($order->status, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)) {
                // The order was closed (e.g. event cancelled) after the callback checked it but
                // before settlement: the buyer WAS charged, so the caller must record a refund.
                throw new \DomainException("Cannot hold funds on a {$order->status} order.");
            }
            if ($order->status !== Order::STATUS_PENDING) {
                return; // idempotent: already settled
            }

            $this->placeInEscrow($order);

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
        });
    }

    /**
     * Shared hold internals (online + manual). MUST run inside the caller's DB transaction
     * with $order already locked and verified pending. Sells the listing (accepted → sold,
     * throws DomainException otherwise), marks the order paid and writes the escrow-hold +
     * fee ledger rows. The escrow_hold row is what flagDoubleUse() later voids/penalises.
     */
    private function placeInEscrow(Order $order): void
    {
        $item = $order->items()->firstOrFail();

        // Guard against a racing second buyer / withdrawal: accepted → sold must
        // still be legal. markSold() throws (DomainException) otherwise.
        $listing = Listing::whereKey($item->listing_id)->lockForUpdate()->firstOrFail();
        $listing->markSold();

        $order->forceFill([
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ])->save();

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
    }

    /**
     * Admin asserts they received a manual (bank/WhatsApp) payment: perform the same atomic
     * hold as the online path. There is no gateway amount to reconcile — the amount held is
     * the order's own server-computed total. The buyer's existing PENDING_REVIEW payment is
     * promoted to PAID (no duplicate payment row). Idempotent: a payment already confirmed
     * is a no-op. Throws DomainException if the listing can no longer be sold (caller should
     * then use refundManualUnfulfilled) or the payment isn't a reviewable one for this order.
     */
    public function confirmManualPayment(Order $order, Payment $payment, int $adminId): bool
    {
        return DB::transaction(function () use ($order, $payment, $adminId): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ((int) $payment->order_id !== (int) $order->id) {
                throw new \DomainException('Payment does not belong to this order.');
            }

            // Idempotent: already confirmed.
            if ($payment->status === Payment::STATUS_PAID && $order->status === Order::STATUS_PAID) {
                return false;
            }

            if ($payment->status !== Payment::STATUS_PENDING_REVIEW || $order->status !== Order::STATUS_PENDING) {
                throw new \DomainException("Cannot confirm a {$payment->status} payment on a {$order->status} order.");
            }

            // The admin asserts receipt of exactly the order total, in the order's currency.
            if ((int) $payment->amount_minor !== (int) $order->total_minor || $payment->currency !== $order->currency) {
                throw new \DomainException('Payment amount does not match the order total.');
            }

            $this->placeInEscrow($order);

            $payment->forceFill([
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
                'raw_response' => array_merge((array) $payment->raw_response, [
                    'confirmed_by' => $adminId,
                    'confirmed_at' => now()->toIso8601String(),
                ]),
            ])->save();

            // Count the coupon redemption only on a REAL transition, atomically with the hold.
            if ($order->coupon_code) {
                try {
                    Coupon::where('code', $order->coupon_code)->increment('redeemed_count');
                } catch (\Throwable) {
                    Log::warning('Coupon redemption count failed', ['order_id' => $order->id, 'coupon' => $order->coupon_code]);
                }
            }

            return true;
        });
    }

    /**
     * A gateway capture arrived for an order that is no longer payable online (e.g. an admin
     * already confirmed a manual payment). Record the double charge as a PENDING refund for
     * ops. Idempotent per gateway reference; never fires for the capture that settled the order.
     */
    public function refundDuplicateCapture(Order $order, PaymentResult $result, string $gateway): bool
    {
        return DB::transaction(function () use ($order, $result, $gateway): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === Order::STATUS_PENDING || $result->reference === '') {
                return false;
            }

            $seen = $order->payments()->where('gateway_reference', $result->reference)
                ->whereIn('status', [Payment::STATUS_PAID, Payment::STATUS_REFUNDED])->exists();
            if ($seen) {
                return false;
            }

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'gateway_reference' => $result->reference,
                'amount_minor' => $result->amountMinor,
                'currency' => $result->currency,
                'status' => Payment::STATUS_REFUNDED,
                'raw_response' => $result->raw,
                'paid_at' => now(),
            ]);

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $order->buyer_id,
                'type' => Transaction::TYPE_REFUND,
                'amount_minor' => $result->amountMinor,
                'currency' => $result->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['reason' => 'duplicate_payment', 'gateway_reference' => $result->reference],
            ]);

            Log::warning('Duplicate gateway capture on a settled order; refund recorded', [
                'order_id' => $order->id, 'reference' => $result->reference,
            ]);

            return true;
        });
    }

    /**
     * Expire a manual payment whose seat hold lapsed without admin action. No money moved
     * (never held): payment fails, order is cancelled, the listing returns to the market.
     * Idempotent; re-checks state under lock so it never races an admin confirm.
     */
    public function expireManualPayment(Order $order, Payment $payment): bool
    {
        return DB::transaction(function () use ($order, $payment): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ((int) $payment->order_id !== (int) $order->id
                || $payment->status !== Payment::STATUS_PENDING_REVIEW
                || $order->status !== Order::STATUS_PENDING) {
                return false;
            }

            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'raw_response' => array_merge((array) $payment->raw_response, [
                    'expired_at' => now()->toIso8601String(),
                    'note' => 'expired',
                ]),
            ])->save();

            $order->forceFill(['status' => Order::STATUS_CANCELLED])->save();

            return true;
        });
    }

    /**
     * Buyer abandons their own PENDING order (e.g. a manual-payment hold they no longer want).
     * A pure abandoned reservation moves no money (no ledger row). If a manual payment is under
     * review the buyer has already asserted a bank transfer, so a pending REFUND ledger row is
     * written (same transaction, before the payment is failed) for ops to reconcile: admin
     * confirms the transfer arrived (markRefunded) or handles it if it never did. Under a
     * row lock it only acts on a still-`pending` order that has NO paid/initiated/refunded payment
     * (a gateway charge in flight must resolve via its webhook, never be orphaned here): a
     * pending_review manual payment is failed, the order is cancelled and the seat hold released
     * (reserved_until = now) so the listing returns to the market. Paid/attended/held orders are
     * never touched. Returns false (no-op) when the order is not cancellable. Ownership is the
     * caller's job (scope via the buyer's own orders()).
     */
    public function cancelPendingByBuyer(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_PENDING) {
                return false;
            }

            $payments = Payment::where('order_id', $order->id)->lockForUpdate()->get();

            $blocking = [Payment::STATUS_PAID, Payment::STATUS_INITIATED, Payment::STATUS_REFUNDED];
            if ($payments->contains(fn (Payment $p) => in_array($p->status, $blocking, true))) {
                return false;
            }

            $underReview = $payments->where('status', Payment::STATUS_PENDING_REVIEW);

            // The buyer asserted a transfer: keep it tracked (admin Refunds queue), never untracked.
            if ($underReview->isNotEmpty()) {
                Transaction::create([
                    'order_id' => $order->id,
                    'user_id' => $order->buyer_id,
                    'type' => Transaction::TYPE_REFUND,
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency,
                    'status' => Transaction::STATUS_PENDING,
                    'meta' => ['reason' => 'buyer_cancelled', 'manual' => true],
                ]);
            }

            foreach ($underReview as $payment) {
                $payment->forceFill([
                    'status' => Payment::STATUS_FAILED,
                    'raw_response' => array_merge((array) $payment->raw_response, [
                        'cancelled_by_buyer_at' => now()->toIso8601String(),
                        'note' => 'cancelled_by_buyer',
                    ]),
                ])->save();
            }

            $order->forceFill([
                'status' => Order::STATUS_CANCELLED,
                'reserved_until' => now(), // free the seat immediately
            ])->save();

            return true;
        });
    }

    /**
     * Admin rejects a manual payment (not received / invalid proof). No money moved: the
     * payment fails and the order is cancelled; the listing was never sold so it simply
     * returns to the market once the hold is dropped. Idempotent.
     */
    public function rejectManualPayment(Order $order, Payment $payment, int $adminId, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $payment, $adminId, $note) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ((int) $payment->order_id !== (int) $order->id) {
                throw new \DomainException('Payment does not belong to this order.');
            }

            if ($payment->status === Payment::STATUS_FAILED) {
                return;
            }

            if ($payment->status !== Payment::STATUS_PENDING_REVIEW || $order->status !== Order::STATUS_PENDING) {
                throw new \DomainException("Cannot reject a {$payment->status} payment on a {$order->status} order.");
            }

            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'raw_response' => array_merge((array) $payment->raw_response, [
                    'rejected_by' => $adminId,
                    'rejected_at' => now()->toIso8601String(),
                    'note' => $note,
                ]),
            ])->save();

            $order->forceFill(['status' => Order::STATUS_CANCELLED])->save();
        });
    }

    /**
     * The admin confirmed receipt but the listing can no longer be sold (withdrawn / taken).
     * Mirror refundUnfulfilled: payment → refunded, a pending refund ledger row for ops.
     */
    public function refundManualUnfulfilled(Order $order, Payment $payment, int $adminId): void
    {
        DB::transaction(function () use ($order, $payment, $adminId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ((int) $payment->order_id !== (int) $order->id
                || $payment->status !== Payment::STATUS_PENDING_REVIEW
                || $order->status !== Order::STATUS_PENDING) {
                return;
            }

            $payment->forceFill([
                'status' => Payment::STATUS_REFUNDED,
                'raw_response' => array_merge((array) $payment->raw_response, ['refunded_by' => $adminId]),
            ])->save();

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $order->buyer_id,
                'type' => Transaction::TYPE_REFUND,
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['reason' => 'unfulfilled_listing', 'manual' => true],
            ]);

            $order->forceFill(['status' => Order::STATUS_REFUNDED])->save();
            $this->resolveOpenIssue($order); // same transaction: a voided order leaves the open-issue set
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
                // Order already closed (cancelled/refunded) but the gateway captured funds:
                // record the charge as a pending refund instead of dropping it. No-op for
                // settled orders (the same reference is already a paid Payment).
                $this->refundDuplicateCapture($order, $result, $gateway);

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
            $this->resolveOpenIssue($order); // same transaction: a voided order leaves the open-issue set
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

            $cancelled = $order->items()->with('listing.event')->get()
                ->contains(fn ($it) => $it->listing?->event?->isCancelled());
            if ($cancelled) {
                throw new \DomainException('The event was cancelled.');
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

    /**
     * System fallback for a buyer who never confirms: once the event started more than
     * `app.auto_attendance_after_event_hours` business hours ago, move paid → attended and start
     * the payout window exactly like confirmAttendance(). Idempotent no-op for any non-paid order
     * (so disputed/cancelled/refunded/attended/released are never touched); throws DomainException
     * if the fallback window has not elapsed. Returns true only when it actually transitioned.
     */
    public function autoConfirmAttendance(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_PAID) {
                return false;
            }

            if ($order->hasOpenIssue()) {
                return false; // buyer reported a problem: an admin must look before any auto-attend/payout
            }

            $fallbackHours = (int) config('app.auto_attendance_after_event_hours', 72);
            $items = $order->items()->with('listing.event')->get();
            if ($items->contains(fn ($it) => $it->listing?->event?->isCancelled())) {
                return false; // cancelled event: left to the cancel/refund flow, never auto-attended
            }
            $eligible = $items->isNotEmpty() && $items->every(function ($it) use ($fallbackHours) {
                $start = $it->listing?->event?->starts_at;

                return $start && BusinessHours::add($start, $fallbackHours)->lte(now());
            });
            if (! $eligible) {
                throw new \DomainException('The attendance fallback window has not elapsed yet.');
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

            return true;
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

            if ($order->hasOpenIssue()) {
                throw new \DomainException('No payout while a buyer-reported issue is open.');
            }

            if ($order->items()->with('listing.event')->get()->contains(fn ($it) => $it->listing?->event?->isCancelled())) {
                throw new \DomainException('No payout for a cancelled event.');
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
                $this->resolveOpenIssue($order);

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
            $this->resolveOpenIssue($order); // the report has been acted on: leaves the open-issue set

            return $penalty;
        });
    }

    /** Stamp a buyer-reported issue as handled. Moves no money; caller holds the order lock. */
    private function resolveOpenIssue(Order $order): void
    {
        if ($order->hasOpenIssue()) {
            $order->forceFill(['issue_resolved_at' => now()])->save();
        }
    }

    /** Admin dismisses/handles a buyer-reported issue without any money movement. Idempotent. */
    public function resolveIssue(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->hasOpenIssue()) {
                return false;
            }
            $this->resolveOpenIssue($order);

            return true;
        });
    }

    /**
     * Refund one order because its event was cancelled. Cancellation policy per order state:
     *  - paid / attended : money is HELD → void the pending escrow hold, record a PENDING refund
     *                      ledger row for the full order total (ops reconciles it on the Refunds
     *                      page), mark the buyer's paid Payment(s) refunded, order → refunded.
     *  - released        : payout already paid to the seller; NOT clawed back automatically (no-op).
     *  - disputed        : the double-use/penalty flow owns it (no-op).
     *  - refunded / cancelled : already terminal (no-op, makes re-running the cancel idempotent).
     *  - pending         : never paid; nothing to refund — see cancelUnpaidForCancelledEvent().
     * State is re-read under lock; returns true only when this call actually refunded the order.
     */
    public function refundForCancelledEvent(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [Order::STATUS_PAID, Order::STATUS_ATTENDED], true)) {
                return false;
            }

            $order->transactions()
                ->where('type', Transaction::TYPE_ESCROW_HOLD)
                ->where('status', Transaction::STATUS_PENDING)
                ->update(['status' => Transaction::STATUS_VOID]);

            // The buyer gets the full total back, so the platform fee + VAT is no longer revenue.
            $order->transactions()
                ->where('type', Transaction::TYPE_FEE)
                ->where('status', '!=', Transaction::STATUS_VOID)
                ->update(['status' => Transaction::STATUS_VOID]);

            $order->payments()
                ->where('status', Payment::STATUS_PAID)
                ->update(['status' => Payment::STATUS_REFUNDED]);

            Transaction::create([
                'order_id' => $order->id,
                'user_id' => $order->buyer_id,
                'type' => Transaction::TYPE_REFUND,
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => Transaction::STATUS_PENDING,
                'meta' => ['reason' => 'event_cancelled'],
            ]);

            $order->forceFill(['status' => Order::STATUS_REFUNDED])->save();
            $this->resolveOpenIssue($order); // same transaction: a voided order leaves the open-issue set

            return true;
        });
    }

    /**
     * Cancel an UNPAID (pending) order whose event was cancelled. Nothing was charged/held, so no
     * refund row is written, EXCEPT when a manual payment is under review (money may have been
     * sent): that gets a pending refund row, the payment is failed and the order → cancelled.
     * Any other order state is a no-op (returns false). Idempotent; re-checks state under lock.
     */
    public function cancelUnpaidForCancelledEvent(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_PENDING) {
                return false;
            }

            // A manual payment under review means the buyer may already have transferred money:
            // leave a pending refund row so it surfaces on the Refunds page, not untracked.
            if ($order->payments()->where('status', Payment::STATUS_PENDING_REVIEW)->exists()) {
                Transaction::create([
                    'order_id' => $order->id,
                    'user_id' => $order->buyer_id,
                    'type' => Transaction::TYPE_REFUND,
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency,
                    'status' => Transaction::STATUS_PENDING,
                    'meta' => ['reason' => 'event_cancelled', 'manual' => true],
                ]);

                $order->payments()
                    ->where('status', Payment::STATUS_PENDING_REVIEW)
                    ->update(['status' => Payment::STATUS_FAILED]);
            }

            $order->forceFill(['status' => Order::STATUS_CANCELLED])->save();
            $this->resolveOpenIssue($order); // same transaction: a voided order leaves the open-issue set

            return true;
        });
    }
}

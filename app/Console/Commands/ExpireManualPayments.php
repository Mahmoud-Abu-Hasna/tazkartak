<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Escrow\EscrowService;
use Illuminate\Console\Command;

/**
 * Frees seats held by manual (bank/WhatsApp) payments that nobody reviewed before the hold
 * (plus grace) lapsed. Moves no money — these payments were never held. Safe to re-run.
 */
class ExpireManualPayments extends Command
{
    protected $signature = 'payments:expire-manual';

    protected $description = 'Expire manual payments whose seat hold has lapsed and release the listing';

    public function handle(EscrowService $escrow): int
    {
        $cutoff = now()->subMinutes((int) config('app.manual_payment_expiry_grace_minutes'));
        $expired = 0;

        Payment::where('status', Payment::STATUS_PENDING_REVIEW)
            ->whereHas('order', fn ($q) => $q->where('status', 'pending')->where('reserved_until', '<', $cutoff))
            ->with('order')
            ->chunkById(100, function ($payments) use ($escrow, &$expired) {
                foreach ($payments as $payment) {
                    if ($escrow->expireManualPayment($payment->order, $payment)) {
                        $expired++;
                    }
                }
            });

        $this->info("Expired {$expired} manual payment(s).");

        return self::SUCCESS;
    }
}

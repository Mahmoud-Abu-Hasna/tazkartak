<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Escrow\EscrowService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Pays out escrow holds whose payout window has elapsed on attended orders. All guards live in
 * EscrowService::releasePayout (re-checked under lock), so this is safe to re-run.
 */
class ReleaseDuePayouts extends Command
{
    protected $signature = 'escrow:release-due';

    protected $description = 'Release escrow payouts for attended orders whose payout window has elapsed';

    public function handle(EscrowService $escrow): int
    {
        $released = 0;

        Order::releasable() // attended + due escrow hold (shared with the admin filter)
            ->withoutOpenIssue() // a buyer-reported issue pauses payout until an admin resolves it
            ->chunkById(100, function ($orders) use ($escrow, &$released) {
                foreach ($orders as $order) {
                    try {
                        $escrow->releasePayout($order);
                        $released++;
                    } catch (\DomainException) {
                        // A guard legitimately rejected it (state changed / window not elapsed) — skip.
                    } catch (\Throwable $e) {
                        Log::error('Auto payout release failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        $this->info("Released {$released} payout(s).");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Escrow\EscrowService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Fallback so funds can't freeze when a buyer never confirms attendance: paid orders whose event
 * started more than `app.auto_attendance_after_event_hours` business hours ago are auto-attended.
 * The precise business-hours cut-off is enforced inside EscrowService::autoConfirmAttendance (under
 * lock); the query below only pre-filters with a calendar lower bound (business hours are never
 * shorter than calendar hours), because BusinessHours has no subtraction.
 */
class AutoConfirmAttendance extends Command
{
    protected $signature = 'escrow:auto-attend';

    protected $description = 'Auto-confirm attendance for paid orders whose event started long enough ago';

    public function handle(EscrowService $escrow): int
    {
        $cutoff = now()->subHours((int) config('app.auto_attendance_after_event_hours', 72));
        $confirmed = 0;

        Order::where('status', Order::STATUS_PAID)
            ->withoutOpenIssue() // a buyer-reported issue pauses auto-attend until an admin resolves it
            ->whereHas('items.listing.event', fn ($q) => $q->where('starts_at', '<=', $cutoff))
            ->chunkById(100, function ($orders) use ($escrow, &$confirmed) {
                foreach ($orders as $order) {
                    try {
                        if ($escrow->autoConfirmAttendance($order)) {
                            $confirmed++;
                        }
                    } catch (\DomainException) {
                        // Business-hours window not elapsed yet (weekend skew) — retry next run.
                    } catch (\Throwable $e) {
                        Log::error('Auto attendance confirmation failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        $this->info("Auto-confirmed attendance for {$confirmed} order(s).");

        return self::SUCCESS;
    }
}

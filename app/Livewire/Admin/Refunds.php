<?php

namespace App\Livewire\Admin;

use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Outstanding buyer refunds (pending refund ledger rows) awaiting manual reconciliation. */
#[Layout('components.layouts.admin')]
class Refunds extends Component
{
    use WithPagination;
    use Concerns\RequiresPermission;

    protected string $permission = 'view-refunds';

    /** Mark a refund as reconciled/paid out (pending → released). Refund rows only; idempotent. */
    public function markRefunded(int $transactionId): void
    {
        $this->authorizeManage('manage-refunds');
        $updated = DB::transaction(function () use ($transactionId): int {
            $tx = Transaction::whereKey($transactionId)
                ->where('type', Transaction::TYPE_REFUND)
                ->where('status', Transaction::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if (! $tx) {
                return 0;
            }

            // Audit trail: merge (never clobber) who reconciled it and when.
            return Transaction::whereKey($tx->id)
                ->where('status', Transaction::STATUS_PENDING)
                ->update([
                    'status' => Transaction::STATUS_RELEASED,
                    'available_at' => now(),
                    'meta' => array_merge((array) $tx->meta, [
                        'refunded_by' => Auth::id(),
                        'refunded_at' => now()->toIso8601String(),
                    ]),
                ]);
        });

        if ($updated === 0) {
            session()->flash('admin_error', __('admin.refunds.not_pending'));

            return;
        }

        session()->flash('admin_status', __('admin.refunds.refunded_msg'));
    }

    public function render()
    {
        return view('livewire.admin.refunds', [
            'refunds' => Transaction::where('type', Transaction::TYPE_REFUND)
                ->where('status', Transaction::STATUS_PENDING)
                ->with(['order', 'user'])
                ->oldest()
                ->paginate(20),
        ])->title(__('admin.refunds.title'));
    }
}

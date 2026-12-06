<?php

namespace App\Livewire\Admin;

use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Outstanding buyer refunds (pending refund ledger rows) awaiting manual reconciliation. */
#[Layout('components.layouts.admin')]
class Refunds extends Component
{
    use WithPagination;
    use Concerns\RequiresAdmin;

    /** Mark a refund as reconciled/paid out (pending → released). Refund rows only; idempotent. */
    public function markRefunded(int $transactionId): void
    {
        $updated = Transaction::whereKey($transactionId)
            ->where('type', Transaction::TYPE_REFUND)
            ->where('status', Transaction::STATUS_PENDING)
            ->update(['status' => Transaction::STATUS_RELEASED, 'available_at' => now()]);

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

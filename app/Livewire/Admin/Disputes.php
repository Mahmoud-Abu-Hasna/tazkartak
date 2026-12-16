<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\Escrow\EscrowService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Disputes extends Component
{
    use WithLocationFilters;

    protected string $permission = 'view-disputes';

    public string $reasonFilter = '';
    public string $penaltyState = '';

    protected function filterProps(): array
    {
        return ['search', 'country_id', 'city_id', 'venue_id', 'dateFrom', 'dateTo', 'reasonFilter', 'penaltyState'];
    }

    /** Mark a penalty as collected (pending → released). */
    public function markCollected(int $orderId): void
    {
        $this->authorizeManage('manage-disputes');
        $order = Order::where('status', Order::STATUS_DISPUTED)->findOrFail($orderId);

        $order->transactions()
            ->where('type', Transaction::TYPE_PENALTY)
            ->where('status', Transaction::STATUS_PENDING)
            ->update(['status' => Transaction::STATUS_RELEASED, 'available_at' => now()]);

        session()->flash('admin_status', __('admin.disputes.collected_msg'));
    }

    /** Dismiss/handle a buyer-reported issue (no money moves) so it stops pausing the payout. */
    public function resolveIssue(int $orderId, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-disputes');
        $order = Order::withOpenIssue()->findOrFail($orderId);

        $escrow->resolveIssue($order);

        session()->flash('admin_status', __('admin.disputes.reported_resolved_msg'));
    }

    public function render()
    {
        $query = Order::where(fn ($q) => $q
            ->where('status', Order::STATUS_DISPUTED)
            ->orWhere(fn ($r) => $r->withOpenIssue()))
            ->with(['items.listing.event', 'items.seller', 'transactions'])
            ->when($this->reasonFilter !== '', fn ($q) => $q->whereHas('transactions', fn ($t) => $t
                ->where('type', Transaction::TYPE_PENALTY)
                ->where('meta->reason', $this->reasonFilter)))
            ->when($this->penaltyState !== '', fn ($q) => $q->whereHas('transactions', fn ($t) => $t
                ->where('type', Transaction::TYPE_PENALTY)
                ->where('status', $this->penaltyState === 'collected' ? Transaction::STATUS_RELEASED : Transaction::STATUS_PENDING)))
            ->when(trim($this->search) !== '', function ($q) {
                $like = $this->likeTerm();
                $q->where(fn ($w) => $w
                    ->where('order_number', 'like', $like)
                    ->orWhereHas('items.seller', fn ($s) => $s->where('name', 'like', $like))
                    ->orWhereHas('items.listing.event', fn ($e) => $e->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like)));
            });

        $this->applyLocationFilters($query, 'items.listing.event');
        $this->applyDateFilters($query);

        return view('livewire.admin.disputes', [
            'orders' => $query->latest()->paginate(20),
        ] + $this->locationOptions())->title(__('admin.disputes.title'));
    }
}

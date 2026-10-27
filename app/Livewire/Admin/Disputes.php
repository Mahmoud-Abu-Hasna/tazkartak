<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Disputes extends Component
{
    /** Mark a penalty as collected (pending → released). */
    public function markCollected(int $orderId): void
    {
        $order = Order::where('status', Order::STATUS_DISPUTED)->findOrFail($orderId);

        $order->transactions()
            ->where('type', Transaction::TYPE_PENALTY)
            ->where('status', Transaction::STATUS_PENDING)
            ->update(['status' => Transaction::STATUS_RELEASED, 'available_at' => now()]);

        session()->flash('admin_status', __('admin.disputes.collected_msg'));
    }

    public function render()
    {
        return view('livewire.admin.disputes', [
            'orders' => Order::where('status', Order::STATUS_DISPUTED)
                ->with(['items.listing.event', 'items.seller', 'transactions'])
                ->latest()
                ->get(),
        ])->title(__('admin.disputes.title'));
    }
}

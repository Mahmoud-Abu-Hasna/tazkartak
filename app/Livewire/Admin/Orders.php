<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Services\Escrow\EscrowService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Orders extends Component
{
    protected function run(int $id, string $method, string $successKey, EscrowService $escrow): void
    {
        $order = Order::findOrFail($id);

        try {
            $escrow->{$method}($order);
            session()->flash('admin_status', __("admin.orders.$successKey"));
        } catch (\DomainException $e) {
            session()->flash('admin_error', __('admin.orders.action_failed', ['reason' => $e->getMessage()]));
        }
    }

    public function confirmAttendance(int $id, EscrowService $escrow): void
    {
        $this->run($id, 'confirmAttendance', 'confirmed_msg', $escrow);
    }

    public function releasePayout(int $id, EscrowService $escrow): void
    {
        $this->run($id, 'releasePayout', 'released_msg', $escrow);
    }

    public function flagDoubleUse(int $id, EscrowService $escrow): void
    {
        $this->run($id, 'flagDoubleUse', 'flagged_msg', $escrow);
    }

    public function render()
    {
        return view('livewire.admin.orders', [
            'orders' => Order::whereIn('status', [
                Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED,
                Order::STATUS_DISPUTED, Order::STATUS_REFUNDED,
            ])
                ->with(['buyer', 'items.listing.event', 'transactions'])
                ->latest()
                ->get(),
        ])->title(__('admin.orders.title'));
    }
}

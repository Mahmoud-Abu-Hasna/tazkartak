<?php

namespace App\Livewire\Admin;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'pendingListings' => Listing::where('status', Listing::STATUS_PENDING)->count(),
            'heldEscrow' => Transaction::where('type', Transaction::TYPE_ESCROW_HOLD)->where('status', Transaction::STATUS_PENDING)->count(),
            'openDisputes' => Order::where('status', Order::STATUS_DISPUTED)->count(),
            'orders' => Order::count(),
        ])->title(__('admin.dashboard.title'));
    }
}

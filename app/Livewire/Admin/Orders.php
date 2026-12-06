<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Models\Order;
use App\Services\Escrow\EscrowService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Orders extends Component
{
    use WithLocationFilters;

    public string $statusFilter = '';

    protected function filterProps(): array
    {
        return ['search', 'country_id', 'city_id', 'venue_id', 'dateFrom', 'dateTo', 'statusFilter'];
    }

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
        $query = Order::whereIn('status', [
            Order::STATUS_PAID, Order::STATUS_ATTENDED, Order::STATUS_RELEASED,
            Order::STATUS_DISPUTED, Order::STATUS_REFUNDED,
        ])
            ->with(['buyer', 'items.listing.event', 'transactions'])
            ->when($this->statusFilter === 'releasable', fn ($q) => $q->releasable())
            ->when($this->statusFilter !== '' && $this->statusFilter !== 'releasable', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $like = $this->likeTerm();
                $q->where(fn ($w) => $w
                    ->where('order_number', 'like', $like)
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', $like))
                    ->orWhereHas('items.listing.event', fn ($e) => $e->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like)));
            });

        $this->applyLocationFilters($query, 'items.listing.event');
        $this->applyDateFilters($query);

        return view('livewire.admin.orders', [
            'orders' => $query->latest()->paginate(20),
        ] + $this->locationOptions())->title(__('admin.orders.title'));
    }
}

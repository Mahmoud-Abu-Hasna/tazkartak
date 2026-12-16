<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Models\Order;
use App\Services\Escrow\EscrowService;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Orders extends Component
{
    use WithLocationFilters;

    protected string $permission = 'view-orders';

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
            // Log the real (English, internal) reason; only ever show a translated, operator-safe message.
            Log::warning('Admin order action refused', ['order_id' => $order->id, 'action' => $method, 'reason' => $e->getMessage()]);
            session()->flash('admin_error', __('admin.orders.'.$this->errorKey($e)));
        }
    }

    /** Map an EscrowService guard exception to a stable translated key (never echo the message). */
    protected function errorKey(\DomainException $e): string
    {
        $m = $e->getMessage();

        return match (true) {
            $m === 'Payout requires confirmed attendance.' => 'payout_needs_attendance',
            $m === 'No payout while a buyer-reported issue is open.' => 'payout_blocked_issue',
            $m === 'No payout for a cancelled event.',
            $m === 'The event was cancelled.' => 'event_cancelled',
            $m === 'Payout window has not elapsed yet.' => 'payout_not_due',
            $m === 'The attendance fallback window has not elapsed yet.' => 'attendance_not_due',
            $m === 'The event has not started yet.' => 'event_not_started',
            str_starts_with($m, 'Cannot confirm attendance from'),
            str_starts_with($m, 'Cannot flag double-use from') => 'attendance_bad_state',
            default => 'action_failed',
        };
    }

    public function confirmAttendance(int $id, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-orders');
        $this->run($id, 'confirmAttendance', 'confirmed_msg', $escrow);
    }

    public function releasePayout(int $id, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-orders');
        $this->run($id, 'releasePayout', 'released_msg', $escrow);
    }

    public function flagDoubleUse(int $id, EscrowService $escrow): void
    {
        $this->authorizeManage('manage-orders');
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

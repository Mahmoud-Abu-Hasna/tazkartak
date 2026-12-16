<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\WithLocationFilters;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Listings extends Component
{
    use WithLocationFilters;

    protected string $permission = 'view-listings';

    public string $statusFilter = '';

    protected function filterProps(): array
    {
        return ['search', 'country_id', 'city_id', 'venue_id', 'dateFrom', 'dateTo', 'statusFilter'];
    }
    public ?int $rejectingId = null;
    public string $rejectReason = '';

    public function accept(int $id): void
    {
        $this->authorizeManage('manage-listings');
        $listing = Listing::where('status', Listing::STATUS_PENDING)->findOrFail($id);
        $listing->markAccepted(Auth::id());
        session()->flash('admin_status', __('admin.listings.accepted_msg'));
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->rejectReason = '';
    }

    public function cancelReject(): void
    {
        $this->reset(['rejectingId', 'rejectReason']);
    }

    public function reject(): void
    {
        $this->authorizeManage('manage-listings');
        $this->validate(['rejectReason' => ['required', 'string', 'min:3', 'max:255']]);

        $listing = Listing::where('status', Listing::STATUS_PENDING)->findOrFail($this->rejectingId);
        $listing->markRejected($this->rejectReason, Auth::id());

        $this->reset(['rejectingId', 'rejectReason']);
        session()->flash('admin_status', __('admin.listings.rejected_msg'));
    }

    public function render()
    {
        $query = Listing::query()
            ->with(['event.country', 'event.venue.city', 'sector', 'seller'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $like = $this->likeTerm();
                $q->where(fn ($w) => $w
                    ->whereHas('event', fn ($e) => $e->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like))
                    ->orWhereHas('seller', fn ($s) => $s->where('name', 'like', $like)));
            });

        $this->applyLocationFilters($query, 'event');
        $this->applyDateFilters($query);

        return view('livewire.admin.listings', [
            'listings' => $query->latest()->paginate(20),
        ] + $this->locationOptions())->title(__('admin.listings.title'));
    }
}

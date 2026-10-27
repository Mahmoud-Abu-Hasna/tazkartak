<?php

namespace App\Livewire\Admin;

use App\Models\Listing;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Listings extends Component
{
    public ?int $rejectingId = null;
    public string $rejectReason = '';

    public function accept(int $id): void
    {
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
        $this->validate(['rejectReason' => ['required', 'string', 'min:3', 'max:255']]);

        $listing = Listing::where('status', Listing::STATUS_PENDING)->findOrFail($this->rejectingId);
        $listing->markRejected($this->rejectReason, Auth::id());

        $this->reset(['rejectingId', 'rejectReason']);
        session()->flash('admin_status', __('admin.listings.rejected_msg'));
    }

    public function render()
    {
        return view('livewire.admin.listings', [
            'listings' => Listing::where('status', Listing::STATUS_PENDING)
                ->with(['event.country', 'event.venue', 'sector', 'seller'])
                ->latest()
                ->get(),
        ])->title(__('admin.listings.title'));
    }
}

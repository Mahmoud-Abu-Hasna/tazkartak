<?php

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin inbox for public contact-form enquiries (triage: open / handled). */
#[Layout('components.layouts.admin')]
class ContactMessages extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-contact-messages';
    use WithPagination;

    /** '' = all, 'open', 'handled' */
    public string $filter = 'open';

    public ?int $viewingId = null;

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        $this->viewingId = ContactMessage::findOrFail($id)->id;
    }

    public function close(): void
    {
        $this->viewingId = null;
    }

    public function markHandled(int $id): void
    {
        $this->authorizeManage('manage-contact-messages');
        $msg = ContactMessage::findOrFail($id);

        if (! $msg->is_handled) {
            $msg->forceFill([
                'status' => ContactMessage::STATUS_HANDLED,
                'is_handled' => true,
                'handled_at' => now(),
                'handled_by' => Auth::id(),
            ])->save();
        }

        session()->flash('admin_status', __('admin.contact_messages.handled_msg'));
    }

    public function render()
    {
        $messages = ContactMessage::query()
            ->with('handler')
            ->when($this->filter === 'open', fn ($q) => $q->where('is_handled', false))
            ->when($this->filter === 'handled', fn ($q) => $q->where('is_handled', true))
            ->orderByDesc('is_high_priority')
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.contact-messages', [
            'messages' => $messages,
            'viewing' => $this->viewingId ? ContactMessage::with(['handler', 'country'])->find($this->viewingId) : null,
        ])->title(__('admin.contact_messages.title'));
    }
}

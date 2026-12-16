<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Users extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-users';
    use WithPagination;

    public string $search = '';
    public string $role = '';
    public string $status = '';

    /** Toggle a boolean role flag; never on your own account. */
    public function toggleFlag(int $id, string $flag): void
    {
        $this->authorizeManage('manage-staff');
        if (! in_array($flag, ['is_buyer', 'is_seller', 'is_admin'], true)) {
            return;
        }

        $user = User::findOrFail($id);
        abort_if($user->id === Auth::id(), 403);
        abort_if($user->hasRole('super_admin') && ! Auth::user()->hasRole('super_admin'), 403);

        $demoting = $flag === 'is_admin' && (bool) $user->is_admin;

        $user->forceFill([$flag => ! $user->{$flag}])->save();

        if ($demoting) {
            $user->syncRoles([]);
        }
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeManage('manage-staff');
        $user = User::findOrFail($id);
        abort_if($user->id === Auth::id(), 403);
        abort_if($user->hasRole('super_admin') && ! Auth::user()->hasRole('super_admin'), 403);

        $user->forceFill(['status' => $user->status === 'active' ? 'blocked' : 'active'])->save();
    }

    public function updated($name): void
    {
        if (in_array($name, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'role', 'status']);
        $this->resetPage();
    }

    public function render()
    {
        $term = '%'.addcslashes(trim($this->search), '%_\\').'%';

        $users = User::query()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term)
            ))
            ->when(in_array($this->role, ['buyer', 'seller', 'admin'], true),
                fn ($q) => $q->where('is_'.$this->role, true))
            ->when(in_array($this->status, ['active', 'blocked'], true),
                fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.users', [
            'users' => $users,
        ])->title(__('admin.users.title'));
    }
}

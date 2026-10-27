<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Users extends Component
{
    /** Toggle a boolean role flag; never on your own account. */
    public function toggleFlag(int $id, string $flag): void
    {
        if (! in_array($flag, ['is_buyer', 'is_seller', 'is_admin'], true)) {
            return;
        }

        $user = User::findOrFail($id);
        abort_if($user->id === Auth::id(), 403);

        $user->forceFill([$flag => ! $user->{$flag}])->save();
    }

    public function toggleStatus(int $id): void
    {
        $user = User::findOrFail($id);
        abort_if($user->id === Auth::id(), 403);

        $user->forceFill(['status' => $user->status === 'active' ? 'blocked' : 'active'])->save();
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::orderByDesc('is_admin')->orderBy('name')->get(),
        ])->title(__('admin.users.title'));
    }
}

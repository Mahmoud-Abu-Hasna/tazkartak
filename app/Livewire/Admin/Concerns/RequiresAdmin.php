<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Defence in depth for admin Livewire components: re-check the admin flag on EVERY request
 * (initial mount and every subsequent action/update), so a demoted admin's live snapshot
 * cannot keep performing state changes.
 */
trait RequiresAdmin
{
    public function bootRequiresAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }
}

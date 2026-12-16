<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Two-layer, per-request guard for admin Livewire components. Runs on EVERY request
 * (initial mount and every later action/update), so a demoted admin's live snapshot
 * cannot keep working.
 *
 *  1. Coarse panel gate: the user must still be an admin (defence in depth, mirrors
 *     the EnsureUserIsAdmin middleware).
 *  2. Fine screen gate: if the component declares `protected string $permission = 'view-x';`
 *     the user must `can()` it. super_admin passes through the Gate::before bypass.
 *     A component with no/empty $permission keeps the old isAdmin-only behaviour.
 *
 * NOTE: the `$permission` property is declared by the using component, not here. PHP
 * fatals when a trait and its using class declare the same property with different
 * defaults, so the trait reads it defensively instead (absent = '').
 */
trait RequiresPermission
{
    public function bootRequiresPermission(): void
    {
        $user = Auth::user();

        abort_unless($user?->isAdmin(), 403);

        $permission = property_exists($this, 'permission') ? (string) $this->permission : '';

        if ($permission !== '') {
            abort_unless($user->can($permission), 403);
        }
    }

    /** Gate a mutating action behind its manage-* permission (first line of the action). */
    protected function authorizeManage(string $permission): void
    {
        abort_unless(Auth::user()?->can($permission), 403);
    }
}

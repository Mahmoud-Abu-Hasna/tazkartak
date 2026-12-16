<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Admins created before RBAC have is_admin = true but no role, so every permission check
 * would lock them out. Give each role-less admin the super_admin role. Idempotent: users
 * that already hold any role are left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('super_admin', 'web');

        User::query()
            ->where('is_admin', true)
            ->whereDoesntHave('roles')
            ->each(fn (User $user) => $user->assignRole($role));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally a no-op: role assignments are not reverted.
    }
};

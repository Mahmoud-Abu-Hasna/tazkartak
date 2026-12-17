<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermissionsSeeder extends Seeder
{
    /** One card per admin area: view-* to see a screen, manage-*\/export-* for actions. */
    public const PERMISSIONS = [
        'view-dashboard',
        'view-listings', 'manage-listings',
        'view-orders', 'manage-orders',
        'view-disputes', 'manage-disputes',
        'view-refunds', 'manage-refunds',
        'view-events', 'manage-events',
        'view-categories', 'manage-categories',
        'view-payment-methods', 'manage-payment-methods',
        'view-manual-payments', 'manage-manual-payments',
        'view-coupons', 'manage-coupons',
        'view-geography', 'manage-geography',
        'view-places', 'manage-places',
        'view-contact-messages', 'manage-contact-messages',
        'view-users', 'manage-staff', 'manage-users',
        'manage-roles',
        'view-reports', 'export-reports',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $super = Role::findOrCreate('super_admin', 'web');
        $super->givePermissionTo(Permission::all());

        // Read-centric default: only the view-* permissions.
        $staff = Role::findOrCreate(\App\Models\User::DEFAULT_STAFF_ROLE, 'web');
        $staff->syncPermissions(
            Permission::where('guard_name', 'web')->where('name', 'like', 'view-%')->get()
        );

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}

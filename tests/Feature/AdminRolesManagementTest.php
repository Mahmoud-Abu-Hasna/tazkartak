<?php

namespace Tests\Feature;

use App\Livewire\Admin\Roles;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** P2.2: roles management screen and its privilege-escalation guards. */
class AdminRolesManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermissionsSeeder::class);
        $this->app->setLocale('en');
    }

    protected function superAdmin(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('super_admin');

        return $u;
    }

    protected function roleManager(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('staff');
        $u->givePermissionTo('manage-roles');

        return $u;
    }

    protected function viewOnly(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('staff');

        return $u;
    }

    public function test_super_admin_creates_role_with_permissions(): void
    {
        Livewire::actingAs($this->superAdmin())->test(Roles::class)
            ->call('create')
            ->set('form_name', 'support')
            ->set('selectedPermissions', ['view-orders', 'manage-orders'])
            ->call('store')
            ->assertHasNoErrors();

        $role = Role::findByName('support');
        $this->assertEqualsCanonicalizing(['view-orders', 'manage-orders'], $role->permissions->pluck('name')->all());
    }

    public function test_super_admin_may_grant_manage_roles_permission(): void
    {
        Livewire::actingAs($this->superAdmin())->test(Roles::class)
            ->call('create')
            ->set('form_name', 'role-admins')
            ->set('selectedPermissions', ['manage-roles'])
            ->call('store')
            ->assertHasNoErrors();

        $this->assertTrue(Role::findByName('role-admins')->hasPermissionTo('manage-roles'));
    }

    public function test_name_required_unique_and_permissions_must_exist(): void
    {
        $c = Livewire::actingAs($this->superAdmin())->test(Roles::class)
            ->call('create')
            ->set('form_name', '')
            ->call('store')
            ->assertHasErrors(['form_name' => 'required']);

        $c->set('form_name', 'staff')->call('store')->assertHasErrors(['form_name' => 'unique']);

        $c->set('form_name', 'ghosts')->set('selectedPermissions', ['no-such-perm'])
            ->call('store')->assertHasErrors('selectedPermissions.0');
        $this->assertNull(Role::where('name', 'ghosts')->first());
    }

    public function test_edit_renames_and_resyncs(): void
    {
        $role = Role::create(['name' => 'support', 'guard_name' => 'web']);
        $role->syncPermissions(['view-orders']);

        Livewire::actingAs($this->superAdmin())->test(Roles::class)
            ->call('edit', $role->id)
            ->assertSet('form_name', 'support')
            ->assertSet('selectedPermissions', ['view-orders'])
            ->set('form_name', 'support-lead')
            ->set('selectedPermissions', ['view-coupons', 'manage-coupons'])
            ->call('store')
            ->assertHasNoErrors();

        $role->refresh();
        $this->assertSame('support-lead', $role->name);
        $this->assertEqualsCanonicalizing(['view-coupons', 'manage-coupons'], $role->permissions->pluck('name')->all());
    }

    public function test_delete_removes_custom_role(): void
    {
        $role = Role::create(['name' => 'temp', 'guard_name' => 'web']);

        Livewire::actingAs($this->superAdmin())->test(Roles::class)->call('delete', $role->id);

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_role_with_users_is_not_deleted(): void
    {
        $role = Role::create(['name' => 'temp', 'guard_name' => 'web']);
        $this->viewOnly()->assignRole('temp');

        Livewire::actingAs($this->superAdmin())->test(Roles::class)->call('delete', $role->id);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_super_admin_and_staff_cannot_be_deleted(): void
    {
        $actor = $this->superAdmin();
        foreach (['super_admin', 'staff'] as $name) {
            Livewire::actingAs($actor)->test(Roles::class)
                ->call('delete', Role::findByName($name)->id)
                ->assertForbidden();
            $this->assertDatabaseHas('roles', ['name' => $name]);
        }
    }

    public function test_super_admin_role_is_read_only_even_for_super_admin(): void
    {
        $role = Role::findByName('super_admin');
        $before = $role->permissions()->count();

        Livewire::actingAs($this->superAdmin())->test(Roles::class)
            ->call('edit', $role->id)
            ->assertSet('readOnly', true)
            ->set('selectedPermissions', [])
            ->call('store')
            ->assertForbidden();

        $this->assertSame($before, $role->permissions()->count());
    }

    public function test_non_super_cannot_grant_manage_roles_or_manage_staff(): void
    {
        foreach (['manage-roles', 'manage-staff'] as $perm) {
            Livewire::actingAs($this->roleManager())->test(Roles::class)
                ->call('create')
                ->set('form_name', 'sneaky')
                ->set('selectedPermissions', ['view-orders', $perm])
                ->call('store')
                ->assertForbidden();
        }
        $this->assertNull(Role::where('name', 'sneaky')->first());
    }

    public function test_non_super_can_manage_ordinary_roles(): void
    {
        Livewire::actingAs($this->roleManager())->test(Roles::class)
            ->call('create')
            ->set('form_name', 'ops')
            ->set('selectedPermissions', ['view-orders'])
            ->call('store')
            ->assertHasNoErrors();

        $this->assertTrue(Role::findByName('ops')->hasPermissionTo('view-orders'));
    }

    public function test_non_super_cannot_edit_or_delete_super_admin(): void
    {
        $id = Role::findByName('super_admin')->id;

        Livewire::actingAs($this->roleManager())->test(Roles::class)->call('edit', $id)->assertForbidden();
        Livewire::actingAs($this->roleManager())->test(Roles::class)->call('delete', $id)->assertForbidden();
        $this->assertDatabaseHas('roles', ['name' => 'super_admin']);
    }

    public function test_user_without_manage_roles_is_forbidden_everywhere(): void
    {
        $this->actingAs($this->viewOnly())->get(route('admin.roles'))->assertForbidden();

        $role = Role::create(['name' => 'temp', 'guard_name' => 'web']);
        // Mount while privileged, then lose the permission: every later request must be refused.
        $u = $this->roleManager();
        $snapshots = [];
        foreach (range(1, 4) as $i) {
            $snapshots[] = Livewire::actingAs($u)->test(Roles::class);
        }
        $u->revokePermissionTo('manage-roles');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([['create', []], ['edit', [$role->id]], ['store', []], ['delete', [$role->id]]] as $i => [$m, $args]) {
            $snapshots[$i]->call($m, ...$args)->assertForbidden();
        }
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_screen_renders_for_manager(): void
    {
        $this->actingAs($this->superAdmin())->get(route('admin.roles'))->assertOk()->assertSee('super_admin');
    }
}

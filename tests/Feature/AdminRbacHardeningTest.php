<?php

namespace Tests\Feature;

use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Users;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** P2.5: subset-authorization model and takeover/escalation guards for staff + roles management. */
class AdminRbacHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermissionsSeeder::class);
        $this->app->setLocale('en');
    }

    protected function admin(array $roles = ['staff'], array $perms = [], array $attrs = []): User
    {
        $u = User::factory()->create(['is_admin' => true] + $attrs);
        $u->assignRole($roles);
        if ($perms) {
            $u->givePermissionTo($perms);
        }

        return $u;
    }

    protected function super(array $attrs = []): User
    {
        return $this->admin(['super_admin'], [], $attrs);
    }

    // ---------------- Users ----------------

    public function test_editing_a_non_admin_customer_is_forbidden(): void
    {
        $customer = User::factory()->create(['is_admin' => false, 'email' => 'cust@example.com']);

        foreach ([$this->super(), $this->admin(['staff'], ['manage-staff'])] as $actor) {
            Livewire::actingAs($actor)->test(Users::class)->call('edit', $customer->id)->assertForbidden();
            Livewire::actingAs($actor)->test(Users::class)->call('startResetPassword', $customer->id)->assertForbidden();
        }
        $this->assertSame('cust@example.com', $customer->fresh()->email);
        $this->assertCount(0, $customer->fresh()->roles);
    }

    public function test_self_role_edit_forbidden_for_non_super_and_super(): void
    {
        $mgr = $this->admin(['staff'], ['manage-staff']);
        Livewire::actingAs($mgr)->test(Users::class)->call('edit', $mgr->id)->assertForbidden();

        $super = $this->super();
        $this->super(); // a second super_admin exists; self-edit is still refused
        Livewire::actingAs($super)->test(Users::class)->call('edit', $super->id)->assertForbidden();
        $this->assertTrue($super->fresh()->hasRole('super_admin'));

        Livewire::actingAs($super)->test(Users::class)
            ->set('reset_password', 'Brand-New-Pass1!x')->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword', $super->id)->assertForbidden();
    }

    public function test_non_super_cannot_assign_role_exceeding_own_permissions(): void
    {
        $refunds = Role::create(['name' => 'refunder', 'guard_name' => 'web']);
        $refunds->givePermissionTo(['view-refunds', 'manage-refunds']);
        $mgr = $this->admin(['staff'], ['manage-staff']);
        $target = $this->admin(['staff']);

        $c = Livewire::actingAs($mgr)->test(Users::class)->call('edit', $target->id);
        $c->set('selectedRoles', ['staff', 'refunder'])->call('store')->assertForbidden();
        $this->assertFalse($target->fresh()->hasRole('refunder'));

        // create path too
        $c = Livewire::actingAs($mgr)->test(Users::class)->call('create')
            ->set('form_name', 'N')->set('form_email', 'n@example.com')
            ->set('form_password', 'Str0ng-Passw0rd!x')->set('form_password_confirmation', 'Str0ng-Passw0rd!x')
            ->set('selectedRoles', ['refunder'])->call('store')->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'n@example.com']);

        // a role the actor fully covers is still assignable
        $ok = Role::create(['name' => 'viewer-plus', 'guard_name' => 'web']);
        $ok->givePermissionTo(['view-orders']);
        Livewire::actingAs($mgr)->test(Users::class)->call('edit', $target->id)
            ->set('selectedRoles', ['viewer-plus'])->call('store')->assertHasNoErrors();
        $this->assertTrue($target->fresh()->hasRole('viewer-plus'));
    }

    public function test_non_super_cannot_edit_or_reset_more_privileged_admin(): void
    {
        $alice = $this->admin(['staff'], ['manage-staff']);
        $bob = $this->admin(['staff'], ['manage-refunds']);
        $hash = $bob->password;

        Livewire::actingAs($alice)->test(Users::class)->call('edit', $bob->id)->assertForbidden();
        Livewire::actingAs($alice)->test(Users::class)->call('startResetPassword', $bob->id)->assertForbidden();
        Livewire::actingAs($alice)->test(Users::class)
            ->set('reset_password', 'Brand-New-Pass1!x')->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword', $bob->id)->assertForbidden();
        Livewire::actingAs($alice)->test(Users::class)->call('toggleStatus', $bob->id)->assertForbidden();
        $this->assertSame($hash, $bob->fresh()->password);
        $this->assertSame('active', $bob->fresh()->status);
    }

    public function test_cannot_remove_last_active_super_admin(): void
    {
        // Actor is a super_admin but blocked, so the target is the only ACTIVE super_admin.
        $actor = $this->super(['status' => 'blocked']);
        $only = $this->super();

        Livewire::actingAs($actor)->test(Users::class)->call('edit', $only->id)
            ->set('selectedRoles', ['staff'])->call('store')->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $only->id)->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $only->id, 'is_admin')->assertForbidden();

        $only->refresh();
        $this->assertTrue($only->hasRole('super_admin'));
        $this->assertSame('active', $only->status);
        $this->assertTrue($only->is_admin);
    }

    public function test_self_demotion_and_self_block_forbidden(): void
    {
        $super = $this->super();
        $this->super();
        Livewire::actingAs($super)->test(Users::class)->call('toggleFlag', $super->id, 'is_admin')->assertForbidden();
        Livewire::actingAs($super)->test(Users::class)->call('toggleStatus', $super->id)->assertForbidden();
        $this->assertTrue($super->fresh()->hasRole('super_admin'));
    }

    public function test_editing_and_resetting_ids_are_locked_from_the_client(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);
        $c = Livewire::actingAs($this->super())->test(Users::class);

        foreach (['editingId', 'resettingId'] as $prop) {
            try {
                $c->set($prop, $customer->id);
                $this->fail("$prop must be locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
        // And the action-level target guard still refuses a customer id.
        $c->set('form_name', 'x')->set('form_email', 'x@example.com');
        $c->call('edit', $customer->id)->assertForbidden();
    }

    public function test_array_tampered_selected_roles_yield_4xx_not_500(): void
    {
        $target = $this->admin(['staff']);
        $c = Livewire::actingAs($this->super())->test(Users::class)->call('edit', $target->id);

        $c->set('selectedRoles', [['staff'], 'x'])->call('store');
        $c->assertStatus(422);
        $this->assertTrue($target->fresh()->hasRole('staff'));
    }

    public function test_reset_password_rotates_remember_token(): void
    {
        $target = $this->admin(['staff'], [], ['remember_token' => 'OLD-TOKEN-OLD-TOKEN']);

        Livewire::actingAs($this->super())->test(Users::class)
            ->call('startResetPassword', $target->id)
            ->set('reset_password', 'Brand-New-Pass1!x')->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword')->assertHasNoErrors();

        $new = $target->fresh()->remember_token;
        $this->assertNotSame('OLD-TOKEN-OLD-TOKEN', $new);
        $this->assertSame(60, strlen($new));
    }

    public function test_reset_password_deletes_target_sessions_on_database_driver(): void
    {
        config(['session.driver' => 'database']);
        \Illuminate\Support\Facades\Schema::dropIfExists('sessions');
        \Illuminate\Support\Facades\Schema::create('sessions', function ($t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->longText('payload');
            $t->integer('last_activity');
        });
        $target = $this->admin(['staff']);
        $other = $this->admin(['staff']);
        foreach ([['a', $target->id], ['b', $target->id], ['c', $other->id]] as [$id, $uid]) {
            \Illuminate\Support\Facades\DB::table('sessions')->insert(['id' => $id, 'user_id' => $uid, 'payload' => '', 'last_activity' => time()]);
        }

        Livewire::actingAs($this->super())->test(Users::class)
            ->call('startResetPassword', $target->id)
            ->set('reset_password', 'Brand-New-Pass1!x')->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword')->assertHasNoErrors();

        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $other->id)->count());
    }

    // ---------------- Roles ----------------

    protected function roleManager(array $extra = []): User
    {
        return $this->admin(['staff'], array_merge(['manage-roles'], $extra));
    }

    public function test_non_super_cannot_grant_a_permission_they_lack(): void
    {
        $role = Role::create(['name' => 'ops', 'guard_name' => 'web']);
        $role->givePermissionTo('view-orders');

        // manage-refunds is not held by the actor
        Livewire::actingAs($this->roleManager())->test(Roles::class)
            ->call('edit', $role->id)
            ->set('selectedPermissions', ['view-orders', 'manage-refunds'])
            ->call('store')->assertForbidden();
        Livewire::actingAs($this->roleManager())->test(Roles::class)
            ->call('create')->set('form_name', 'new')->set('selectedPermissions', ['manage-refunds'])
            ->call('store')->assertForbidden();

        $this->assertEqualsCanonicalizing(['view-orders'], $role->fresh()->permissions->pluck('name')->all());
        $this->assertNull(Role::where('name', 'new')->first());

        // holding it makes it grantable
        Livewire::actingAs($this->roleManager(['manage-refunds']))->test(Roles::class)
            ->call('edit', $role->id)
            ->set('selectedPermissions', ['view-orders', 'manage-refunds'])
            ->call('store')->assertHasNoErrors();
        $this->assertTrue($role->fresh()->hasPermissionTo('manage-refunds'));
    }

    public function test_non_super_editing_role_with_manage_staff_succeeds_and_preserves_it(): void
    {
        $role = Role::create(['name' => 'ops', 'guard_name' => 'web']);
        $role->givePermissionTo(['view-orders', 'manage-staff']);
        $actor = $this->roleManager(['manage-staff', 'view-coupons']);

        $c = Livewire::actingAs($actor)->test(Roles::class)->call('edit', $role->id)
            ->assertSet('selectedPermissions', ['view-orders'])
            ->assertSet('preservedPermissions', ['manage-staff']);
        $c->set('selectedPermissions', ['view-coupons'])->call('store')->assertHasNoErrors()->assertOk();

        $this->assertEqualsCanonicalizing(['view-coupons', 'manage-staff'], $role->fresh()->permissions->pluck('name')->all());

        // client cannot add the restricted perm to another role
        $other = Role::create(['name' => 'ops2', 'guard_name' => 'web']);
        Livewire::actingAs($actor)->test(Roles::class)->call('edit', $other->id)
            ->set('selectedPermissions', ['manage-staff'])->call('store')->assertForbidden();
    }

    public function test_non_super_cannot_edit_role_holding_permission_they_lack(): void
    {
        $role = Role::create(['name' => 'refunder', 'guard_name' => 'web']);
        $role->givePermissionTo(['manage-refunds']);

        Livewire::actingAs($this->roleManager())->test(Roles::class)->call('edit', $role->id)->assertForbidden();
        $this->assertTrue($role->fresh()->hasPermissionTo('manage-refunds'));
    }

    public function test_system_roles_cannot_be_renamed(): void
    {
        $staff = Role::findByName('staff');
        Livewire::actingAs($this->super())->test(Roles::class)->call('edit', $staff->id)
            ->assertSet('nameLocked', true)
            ->set('form_name', 'renamed')->call('store')->assertForbidden();
        $this->assertSame('staff', $staff->fresh()->name);

        $sa = Role::findByName('super_admin');
        Livewire::actingAs($this->super())->test(Roles::class)->call('edit', $sa->id)
            ->set('form_name', 'renamed')->call('store')->assertForbidden();
        $this->assertSame('super_admin', $sa->fresh()->name);

        // non-rename edit of staff still works
        Livewire::actingAs($this->super())->test(Roles::class)->call('edit', $staff->id)
            ->set('selectedPermissions', ['view-orders'])->call('store')->assertHasNoErrors();
    }

    public function test_roles_locked_props_and_array_tamper(): void
    {
        $role = Role::create(['name' => 'ops', 'guard_name' => 'web']);
        $c = Livewire::actingAs($this->super())->test(Roles::class)->call('edit', $role->id);

        foreach (['editingId' => 1, 'readOnly' => false, 'nameLocked' => false, 'preservedPermissions' => ['manage-roles']] as $p => $v) {
            try {
                $c->set($p, $v);
                $this->fail("$p must be locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }

        $c->set('selectedPermissions', [['view-orders']])->call('store')->assertStatus(422);
    }
}

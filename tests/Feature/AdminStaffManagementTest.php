<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** P2.1: in-app staff creation/edit/password reset/role assignment and its privilege guards. */
class AdminStaffManagementTest extends TestCase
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

    /** Staff role + manage-staff permission, but not super_admin. */
    protected function manager(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('staff');
        $u->givePermissionTo('manage-staff');

        return $u;
    }

    protected function viewOnly(): User
    {
        $u = User::factory()->create(['is_admin' => true]);
        $u->assignRole('staff');

        return $u;
    }

    protected function fillCreate($component, array $over = [])
    {
        return $component
            ->call('create')
            ->set('form_name', $over['name'] ?? 'New Staffer')
            ->set('form_email', $over['email'] ?? 'new.staff@example.com')
            ->set('form_phone', $over['phone'] ?? '0500000001')
            ->set('form_password', $over['password'] ?? 'Str0ng-Passw0rd!x')
            ->set('form_password_confirmation', $over['password'] ?? 'Str0ng-Passw0rd!x')
            ->set('selectedRoles', $over['roles'] ?? ['staff']);
    }

    public function test_super_admin_creates_staff_who_can_log_in(): void
    {
        Livewire::actingAs($this->superAdmin());
        $c = $this->fillCreate(Livewire::test(Users::class))->call('store');
        $c->assertHasNoErrors();

        $u = User::where('email', 'new.staff@example.com')->firstOrFail();
        $this->assertTrue((bool) $u->is_admin);
        $this->assertSame('active', $u->status);
        $this->assertTrue($u->hasRole('staff'));
        $this->assertNotSame('Str0ng-Passw0rd!x', $u->password);
        $this->assertTrue(Hash::check('Str0ng-Passw0rd!x', $u->password));

        auth()->logout();
        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('login', 'new.staff@example.com')
            ->set('password', 'Str0ng-Passw0rd!x')
            ->call('authenticate')->assertHasNoErrors();
        $this->assertAuthenticatedAs($u);
    }

    public function test_no_roles_selected_defaults_to_staff(): void
    {
        $c = Livewire::actingAs($this->superAdmin())->test(Users::class);
        $this->fillCreate($c, ['roles' => []])->call('store')->assertHasNoErrors();

        $this->assertTrue(User::where('email', 'new.staff@example.com')->first()->hasRole('staff'));
    }

    public function test_duplicate_email_fails_validation(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        $c = Livewire::actingAs($this->superAdmin())->test(Users::class);
        $this->fillCreate($c, ['email' => 'dupe@example.com'])->call('store')
            ->assertHasErrors(['form_email']);
        $this->assertSame(1, User::where('email', 'dupe@example.com')->count());
    }

    public function test_weak_or_unconfirmed_password_rejected(): void
    {
        $c = Livewire::actingAs($this->superAdmin())->test(Users::class);
        $this->fillCreate($c)->set('form_password_confirmation', 'different')->call('store')
            ->assertHasErrors(['form_password']);
        $this->assertDatabaseMissing('users', ['email' => 'new.staff@example.com']);
    }

    public function test_edit_updates_details_and_roles(): void
    {
        $admin = $this->superAdmin();
        $target = User::factory()->create(['is_admin' => true, 'email' => 'old@example.com']);
        $target->assignRole('staff');

        $c = Livewire::actingAs($admin)->test(Users::class)->call('edit', $target->id)
            ->assertSet('form_email', 'old@example.com')
            ->assertSet('selectedRoles', ['staff']);

        $c->set('form_name', 'Renamed')
            ->set('form_email', 'renamed@example.com')
            ->set('form_phone', '0511111111')
            ->set('selectedRoles', ['super_admin'])
            ->call('store')->assertHasNoErrors();

        $target->refresh();
        $this->assertSame('Renamed', $target->name);
        $this->assertSame('renamed@example.com', $target->email);
        $this->assertSame('0511111111', $target->phone);
        $this->assertTrue($target->hasRole('super_admin'));
        $this->assertFalse($target->hasRole('staff'));
    }

    public function test_edit_email_unique_ignores_self_but_not_others(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.com']);
        $target = User::factory()->create(['is_admin' => true, 'email' => 'me@example.com']);
        $target->assignRole('staff');

        $c = Livewire::actingAs($this->superAdmin())->test(Users::class)->call('edit', $target->id);
        $c->call('store')->assertHasNoErrors();
        $c->call('edit', $target->id)->set('form_email', 'taken@example.com')->call('store')
            ->assertHasErrors(['form_email']);
    }

    public function test_reset_password_changes_password(): void
    {
        $target = User::factory()->create(['is_admin' => true, 'password' => 'Old-Passw0rd!xyz']);
        $target->assignRole('staff');

        Livewire::actingAs($this->superAdmin())->test(Users::class)
            ->call('startResetPassword', $target->id)
            ->set('reset_password', 'Brand-New-Pass1!x')
            ->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword')->assertHasNoErrors();

        $this->assertTrue(Hash::check('Brand-New-Pass1!x', $target->fresh()->password));
        $this->assertFalse(Hash::check('Old-Passw0rd!xyz', $target->fresh()->password));
    }

    public function test_reset_password_requires_confirmation(): void
    {
        $target = User::factory()->create(['is_admin' => true]);
        $target->assignRole('staff');

        Livewire::actingAs($this->superAdmin())->test(Users::class)
            ->call('startResetPassword', $target->id)
            ->set('reset_password', 'Brand-New-Pass1!x')
            ->set('reset_password_confirmation', 'nope')
            ->call('resetPassword')->assertHasErrors(['reset_password']);
    }

    public function test_non_super_admin_cannot_create_super_admin(): void
    {
        $c = Livewire::actingAs($this->manager())->test(Users::class);
        $this->fillCreate($c, ['roles' => ['super_admin']])->call('store')->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new.staff@example.com']);
    }

    public function test_non_super_admin_cannot_escalate_via_edit(): void
    {
        $target = User::factory()->create(['is_admin' => true]);
        $target->assignRole('staff');

        Livewire::actingAs($this->manager())->test(Users::class)
            ->call('edit', $target->id)
            ->set('selectedRoles', ['staff', 'super_admin'])
            ->call('store')->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('super_admin'));
    }

    public function test_non_super_admin_can_manage_ordinary_staff(): void
    {
        $c = Livewire::actingAs($this->manager())->test(Users::class);
        $this->fillCreate($c)->call('store')->assertHasNoErrors();

        $this->assertTrue(User::where('email', 'new.staff@example.com')->first()->hasRole('staff'));
    }

    public function test_non_super_admin_cannot_edit_or_reset_super_admin(): void
    {
        $super = $this->superAdmin();
        $hash = $super->password;

        $fresh = fn () => Livewire::actingAs($this->manager())->test(Users::class);
        $fresh()->call('edit', $super->id)->assertForbidden();
        $fresh()->call('startResetPassword', $super->id)->assertForbidden();
        $fresh()->set('reset_password', 'Brand-New-Pass1!x')
            ->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword', $super->id)->assertForbidden();

        $this->assertSame($hash, $super->fresh()->password);
    }

    public function test_view_only_staff_forbidden_on_all_mutations(): void
    {
        $target = User::factory()->create(['is_admin' => true]);
        $target->assignRole('staff');
        $hash = $target->password;

        $fresh = fn () => Livewire::actingAs($this->viewOnly())->test(Users::class);
        $fresh()->call('create')->assertForbidden();
        $fresh()->call('edit', $target->id)->assertForbidden();
        $fresh()->set('form_name', 'X')->set('form_email', 'x@example.com')
            ->set('form_password', 'Str0ng-Passw0rd!x')->set('form_password_confirmation', 'Str0ng-Passw0rd!x')
            ->call('store')->assertForbidden();
        $fresh()->call('update')->assertForbidden();
        $fresh()->call('startResetPassword', $target->id)->assertForbidden();
        $fresh()->set('reset_password', 'Brand-New-Pass1!x')->set('reset_password_confirmation', 'Brand-New-Pass1!x')
            ->call('resetPassword', $target->id)->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
        $this->assertSame($hash, $target->fresh()->password);
    }
}

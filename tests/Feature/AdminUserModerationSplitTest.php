<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** P2.8: manage-users vs manage-staff split, block kills sessions, last-super lock, guard scope. */
class AdminUserModerationSplitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermissionsSeeder::class);
        $this->app->setLocale('en');
    }

    protected function admin(array $perms = [], array $attrs = []): User
    {
        $u = User::factory()->create(['is_admin' => true] + $attrs);
        $u->assignRole('staff');
        if ($perms) {
            $u->givePermissionTo($perms);
        }

        return $u;
    }

    protected function super(array $attrs = []): User
    {
        $u = User::factory()->create(['is_admin' => true] + $attrs);
        $u->assignRole('super_admin');

        return $u;
    }

    public function test_permission_catalog_count_and_assignment(): void
    {
        $this->assertSame(31, Permission::count());
        $this->assertSame(count(RolesPermissionsSeeder::PERMISSIONS), Permission::count());
        $this->assertTrue($this->super()->can('manage-users'));
        $this->assertFalse($this->admin()->can('manage-users'));
    }

    public function test_manage_users_can_moderate_customers_only(): void
    {
        $actor = $this->admin(['manage-users']);
        $customer = User::factory()->create(['is_admin' => false, 'is_buyer' => true, 'is_seller' => false]);

        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $customer->id)->assertOk();
        $this->assertSame('blocked', $customer->fresh()->status);
        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $customer->id);
        $this->assertSame('active', $customer->fresh()->status);

        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $customer->id, 'is_seller');
        $this->assertTrue($customer->fresh()->is_seller);
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $customer->id, 'is_buyer');
        $this->assertFalse($customer->fresh()->is_buyer);

        // Cannot promote a customer to staff.
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $customer->id, 'is_admin')->assertForbidden();
        $this->assertFalse($customer->fresh()->is_admin);

        // Staff targets are off limits.
        $staff = $this->admin();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $staff->id)->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $staff->id, 'is_admin')->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $staff->id, 'is_buyer')->assertForbidden();
        $this->assertSame('active', $staff->fresh()->status);
        $this->assertTrue($staff->fresh()->is_admin);
    }

    public function test_manage_staff_without_manage_users_cannot_moderate_customers(): void
    {
        $actor = $this->admin(['manage-staff']);
        $customer = User::factory()->create(['is_admin' => false]);

        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $customer->id)->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $customer->id, 'is_seller')->assertForbidden();
        $this->assertSame('active', $customer->fresh()->status);

        // ...but still manages a (subset) staff account.
        $staff = $this->admin();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $staff->id)->assertOk();
        $this->assertSame('blocked', $staff->fresh()->status);
    }

    public function test_blocking_clears_sessions_and_rotates_remember_token(): void
    {
        config(['session.driver' => 'database']);
        Schema::dropIfExists('sessions');
        Schema::create('sessions', function ($t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->longText('payload');
            $t->integer('last_activity');
        });
        $target = User::factory()->create(['is_admin' => false, 'remember_token' => 'OLD-TOKEN-OLD-TOKEN']);
        $other = User::factory()->create(['is_admin' => false]);
        foreach ([['a', $target->id], ['b', $target->id], ['c', $other->id]] as [$id, $uid]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $uid, 'payload' => '', 'last_activity' => time()]);
        }

        Livewire::actingAs($this->super())->test(Users::class)->call('toggleStatus', $target->id);

        $this->assertSame('blocked', $target->fresh()->status);
        $this->assertNotSame('OLD-TOKEN-OLD-TOKEN', $target->fresh()->remember_token);
        $this->assertSame(60, strlen($target->fresh()->remember_token));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());

        // Unblocking does not touch the token.
        $token = $target->fresh()->remember_token;
        Livewire::actingAs($this->super())->test(Users::class)->call('toggleStatus', $target->id);
        $this->assertSame('active', $target->fresh()->status);
        $this->assertSame($token, $target->fresh()->remember_token);
    }

    public function test_last_super_admin_guards_still_hold_under_lock(): void
    {
        $actor = $this->super(['status' => 'blocked']);
        $only = $this->super();

        Livewire::actingAs($actor)->test(Users::class)->call('toggleStatus', $only->id)->assertForbidden();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $only->id, 'is_admin')->assertForbidden();
        $this->assertSame('active', $only->fresh()->status);
        $this->assertTrue($only->fresh()->hasRole('super_admin'));

        // With a second active super_admin, demotion is allowed.
        $this->super();
        Livewire::actingAs($actor)->test(Users::class)->call('toggleFlag', $only->id, 'is_admin')->assertOk();
        $this->assertFalse($only->fresh()->is_admin);
        $this->assertFalse($only->fresh()->hasRole('super_admin'));
    }
}

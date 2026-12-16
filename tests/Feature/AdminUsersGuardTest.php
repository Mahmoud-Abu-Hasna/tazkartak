<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users as AdminUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function admin(): User
    {
        return User::where('is_admin', true)->firstOrFail();
    }

    public function test_admin_cannot_remove_their_own_admin_flag_or_roles(): void
    {
        $admin = $this->admin();
        $adminCount = User::where('is_admin', true)->count();

        foreach (['is_admin', 'is_buyer', 'is_seller'] as $flag) {
            $before = (bool) $admin->fresh()->{$flag};
            Livewire::actingAs($admin)->test(AdminUsers::class)->call('toggleFlag', $admin->id, $flag)->assertForbidden();
            $this->assertSame($before, (bool) $admin->fresh()->{$flag});
        }

        $this->assertSame($adminCount, User::where('is_admin', true)->count());
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_cannot_block_themselves(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(AdminUsers::class)->call('toggleStatus', $admin->id)->assertForbidden();

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_unknown_flag_names_are_ignored_server_side(): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->getAttributes();

        Livewire::actingAs($this->admin())->test(AdminUsers::class)
            ->call('toggleFlag', $user->id, 'password')
            ->call('toggleFlag', $user->id, 'status')
            ->call('toggleFlag', $user->id, 'email_verified_at');

        $this->assertSame($before, $user->fresh()->getAttributes());
    }

    public function test_an_admin_can_demote_another_admin_but_one_admin_always_remains(): void
    {
        $first = $this->admin();
        $second = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($first)->test(AdminUsers::class)->call('toggleFlag', $second->id, 'is_admin');
        $this->assertFalse($second->fresh()->is_admin);

        // The remaining (sole) admin cannot demote themselves, so the panel can never be locked out.
        Livewire::actingAs($first)->test(AdminUsers::class)->call('toggleFlag', $first->id, 'is_admin')->assertForbidden();
        $this->assertGreaterThanOrEqual(1, User::where('is_admin', true)->count());
        $this->assertTrue($first->fresh()->is_admin);
    }

    public function test_a_demoted_admin_loses_the_panel_even_with_a_live_component(): void
    {
        $second = User::factory()->create(['is_admin' => true]);
        $second->assignRole('super_admin'); // has a role, so it can mount; demotion must still revoke
        $victim = User::factory()->create();

        $component = Livewire::actingAs($second)->test(AdminUsers::class);

        $second->forceFill(['is_admin' => false])->save();
        $this->actingAs($second->fresh()); // same session, now demoted

        // Re-check on every request (RequiresPermission): the demoted admin's next action is refused.
        $component->call('toggleFlag', $victim->id, 'is_seller')->assertForbidden();
        $this->assertFalse((bool) $victim->fresh()->is_seller);
    }

    public function test_non_admin_cannot_use_the_users_component_or_page(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $target = User::factory()->create();

        Livewire::actingAs($user)->test(AdminUsers::class)->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->assertFalse((bool) $target->fresh()->is_admin);
    }
}

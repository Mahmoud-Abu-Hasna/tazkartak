<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminRbacGatingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function limited(): User
    {
        $role = Role::findOrCreate('limited', 'web');
        $role->syncPermissions([Permission::findByName('view-dashboard', 'web')]);

        $user = User::factory()->create(['is_admin' => true]);
        $user->assignRole($role);

        return $user;
    }

    public function test_limited_role_reaches_only_its_permitted_screen(): void
    {
        $user = $this->limited();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('admin.orders'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
    }

    public function test_staff_role_can_view_orders(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $user->assignRole('staff');

        $this->actingAs($user)->get(route('admin.orders'))->assertOk();
    }

    public function test_admin_flag_without_any_role_is_refused(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_role_without_admin_flag_is_refused(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $user->assignRole('super_admin');

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_super_admin_reaches_every_admin_route(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->assignRole('super_admin');
        $country = Country::query()->firstOrFail();

        foreach ([
            route('admin.dashboard'), route('admin.listings'), route('admin.orders'),
            route('admin.disputes'), route('admin.refunds'), route('admin.events'),
            route('admin.payment-methods'), route('admin.manual-payments'),
            route('admin.geography'), route('admin.geography.cities', $country),
            route('admin.places'), route('admin.coupons'),
            route('admin.contact-messages'), route('admin.users'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_nav_hides_links_the_user_lacks_permission_for(): void
    {
        $this->actingAs($this->limited());
        // Render the layout alone: page bodies (e.g. dashboard tiles) may legitimately link elsewhere.
        $response = $this->blade('<x-layouts.admin>x</x-layouts.admin>');

        $response->assertSee('href="'.route('admin.dashboard').'"', false);
        $response->assertDontSee('href="'.route('admin.orders').'"', false);
        $response->assertDontSee('href="'.route('admin.users').'"', false);
    }

    public function test_nav_shows_every_link_to_super_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->assignRole('super_admin');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        foreach (['dashboard', 'orders', 'users', 'listings', 'contact-messages'] as $r) {
            $response->assertSee('href="'.route('admin.'.$r).'"', false);
        }
    }
}

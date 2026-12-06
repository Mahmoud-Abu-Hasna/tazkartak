<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\Index;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Gaps beyond AuthFlowTest::test_user_can_update_profile_and_password: validation, re-auth, tabs. */
class DashboardProfileTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->app->setLocale('en');
    }

    protected function user(): User
    {
        return User::factory()->create(['password' => Hash::make('OldPassword1!')]);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_profile_name_is_required_and_phone_must_be_unique(): void
    {
        $taken = User::factory()->create(['phone' => '0509998887']);
        $user = $this->user();

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', '')->call('updateProfile')->assertHasErrors('name');

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'Ok')->set('phone', '0509998887')->call('updateProfile')->assertHasErrors('phone');

        $this->assertNotSame('0509998887', $user->fresh()->phone);
        $this->assertSame('0509998887', $taken->fresh()->phone);
    }

    public function test_keeping_your_own_phone_is_not_a_uniqueness_error(): void
    {
        $user = User::factory()->create(['phone' => '0501234567']);

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'Same Phone')->call('updateProfile')->assertHasNoErrors();

        $this->assertSame('Same Phone', $user->fresh()->name);
    }

    public function test_profile_country_and_city_must_exist(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'X')->set('country_id', 999999)->set('city_id', 999999)
            ->call('updateProfile')->assertHasErrors(['country_id', 'city_id']);

        $sa = Country::where('code', 'SA')->firstOrFail();
        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'X')->set('country_id', $sa->id)->call('updateProfile')->assertHasNoErrors();
        $this->assertSame($sa->id, (int) $user->fresh()->country_id);
    }

    public function test_profile_update_cannot_touch_role_or_admin_flags_or_email(): void
    {
        $user = $this->user();
        $email = $user->email;

        Livewire::actingAs($user)->test(Index::class)->set('name', 'New')->call('updateProfile');

        $fresh = $user->fresh();
        $this->assertFalse((bool) $fresh->is_admin);
        $this->assertSame($email, $fresh->email);
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'WrongPassword1!')
            ->set('new_password', 'NewPassword1!')->set('new_password_confirmation', 'NewPassword1!')
            ->call('updatePassword')
            ->assertHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPassword1!', $user->fresh()->password));
    }

    public function test_password_change_requires_matching_confirmation_and_a_strong_password(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'OldPassword1!')
            ->set('new_password', 'NewPassword1!')->set('new_password_confirmation', 'Different1!')
            ->call('updatePassword')->assertHasErrors('new_password');

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'OldPassword1!')
            ->set('new_password', 'abc')->set('new_password_confirmation', 'abc')
            ->call('updatePassword')->assertHasErrors('new_password');

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'OldPassword1!')->call('updatePassword')->assertHasErrors('new_password');

        $this->assertTrue(Hash::check('OldPassword1!', $user->fresh()->password));
    }

    public function test_successful_password_change_clears_the_form_fields(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'OldPassword1!')
            ->set('new_password', 'NewPassword1!')->set('new_password_confirmation', 'NewPassword1!')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('current_password', '')
            ->assertSet('new_password', '')
            ->assertSet('new_password_confirmation', '');

        $this->assertTrue(Hash::check('NewPassword1!', $user->fresh()->password));
        $this->assertFalse(Hash::check('OldPassword1!', $user->fresh()->password));
    }

    public function test_profile_and_rewards_tabs_render_and_unknown_tabs_fall_back(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->withQueryParams(['tab' => 'profile'])->test(Index::class)
            ->assertSet('tab', 'profile')
            ->assertSet('name', $user->name);

        Livewire::actingAs($user)->withQueryParams(['tab' => 'rewards'])->test(Index::class)
            ->assertSet('tab', 'rewards')
            ->assertSee(__('dashboard.rewards.heading'))
            ->assertSee(__('dashboard.rewards.points'))
            ->assertSee(__('dashboard.rewards.coming_soon'));

        Livewire::actingAs($user)->withQueryParams(['tab' => 'nonsense'])->test(Index::class)->assertSet('tab', 'orders');
        // A buyer-only account cannot open the seller-only earnings tab.
        Livewire::actingAs($user)->withQueryParams(['tab' => 'earnings'])->test(Index::class)->assertSet('tab', 'orders');
    }
}

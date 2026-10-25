<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_register_and_is_logged_in(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Mohammed Test')
            ->set('email', 'new@example.com')
            ->set('phone', '0501234567')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('become_seller', true)
            ->set('agree', true)
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::where('email', 'new@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_buyer);
        $this->assertTrue($user->is_seller);
    }

    public function test_registration_requires_terms_consent(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'No Consent')
            ->set('email', 'noconsent@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('agree', false)
            ->call('register')
            ->assertHasErrors(['agree']);

        $this->assertGuest();
    }

    public function test_a_user_can_log_in_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.com',
            'password' => Hash::make('Password123!'),
            'status' => 'active',
        ]);

        Livewire::test(Login::class)
            ->set('login', 'buyer@example.com')
            ->set('password', 'Password123!')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_user_can_log_in_with_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '0559998887',
            'password' => Hash::make('Password123!'),
            'status' => 'active',
        ]);

        Livewire::test(Login::class)
            ->set('login', '0559998887')
            ->set('password', 'Password123!')
            ->call('authenticate');

        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_users_cannot_log_in(): void
    {
        User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => Hash::make('Password123!'),
            'status' => 'blocked',
        ]);

        Livewire::test(Login::class)
            ->set('login', 'blocked@example.com')
            ->set('password', 'Password123!')
            ->call('authenticate')
            ->assertHasErrors('login');

        $this->assertGuest();
    }

    public function test_bad_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'buyer@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        Livewire::test(Login::class)
            ->set('login', 'buyer@example.com')
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors('login');

        $this->assertGuest();
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword1!'),
        ]);

        Livewire::actingAs($user)->test(Index::class)
            ->set('name', 'Updated Name')
            ->set('phone', '0501112223')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('Updated Name', $user->fresh()->name);

        Livewire::actingAs($user)->test(Index::class)
            ->set('current_password', 'OldPassword1!')
            ->set('new_password', 'NewPassword1!')
            ->set('new_password_confirmation', 'NewPassword1!')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NewPassword1!', $user->fresh()->password));
    }
}

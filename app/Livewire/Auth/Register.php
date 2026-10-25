<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\CountryContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public ?string $phone = '';

    public bool $become_seller = false;

    /** Marketing opt-in (not persisted yet — no notifications subsystem in Phase 2). */
    public bool $promotions = false;

    /** Terms + privacy + guarantee consent — required. */
    public bool $agree = false;

    public string $password = '';

    public string $password_confirmation = '';

    public function register(CountryContext $context)
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'phone' => ['nullable', 'string', 'max:32', Rule::unique(User::class, 'phone')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'agree' => ['accepted'],
        ]);

        $country = $context->current();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'password' => $validated['password'],
            'is_buyer' => true,
            'is_seller' => $this->become_seller,
            'locale' => app()->getLocale(),
            'status' => 'active',
            'country_id' => $country?->id,
        ]);

        event(new Registered($user));

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.register')
            ->title(__('auth.register.title').' — '.__('layout.brand'));
    }
}

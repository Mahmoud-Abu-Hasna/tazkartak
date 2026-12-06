<?php

namespace App\Livewire\Dashboard;

use App\Models\City;
use App\Models\Country;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Index extends Component
{
    /** Active tab — bound to the URL so tabs are shareable/back-button friendly. */
    #[Url]
    public string $tab = 'orders';

    // Profile form
    public string $name = '';
    public ?string $phone = '';
    public ?int $country_id = null;
    public ?int $city_id = null;

    // Password form
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    protected const TABS = ['orders', 'listings', 'profile', 'rewards'];

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->phone = $user->phone;
        $this->country_id = $user->country_id;
        $this->city_id = $user->city_id;

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'orders';
        }
    }

    public function selectTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'orders';
    }

    /** Reset the dependent city whenever the country changes. */
    public function updatedCountryId(): void
    {
        $this->city_id = null;
    }

    public function updateProfile()
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($user->id)],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?: null,
            'country_id' => $validated['country_id'],
            'city_id' => $validated['city_id'],
        ]);

        session()->flash('profile_status', __('dashboard.profile.saved'));
    }

    public function updatePassword()
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        Auth::user()->update(['password' => $validated['new_password']]);

        $this->reset('current_password', 'new_password', 'new_password_confirmation');

        session()->flash('password_status', __('dashboard.profile.password_updated'));
    }

    /** Buyer confirms they attended → starts the seller's payout window (escrow). */
    public function confirmAttendance(int $orderId, \App\Services\Escrow\EscrowService $escrow): void
    {
        $order = Auth::user()->orders()->whereKey($orderId)->firstOrFail();

        if ($order->status === \App\Models\Order::STATUS_PAID) {
            try {
                $escrow->confirmAttendance($order);
            } catch (\DomainException) {
                session()->flash('order_error', __('dashboard.orders.attendance_too_early'));

                return;
            }

            session()->flash('order_status', __('dashboard.orders.attendance_done'));
        }
    }

    public function resendVerification(): void
    {
        $user = Auth::user();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
            session()->flash('verify_status', __('dashboard.verify_banner.resent'));
        }
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.dashboard.index', [
            'user' => $user,
            'orders' => $user->orders()->with(['items.listing.event.venue.city', 'items.listing.sector', 'payments'])->latest()->get(),
            'listings' => $user->listings()->with('event')->latest()->get(),
            'countries' => Country::where('is_active', true)->orderBy('sort_order')->get(),
            'cities' => $this->country_id
                ? City::where('country_id', $this->country_id)->where('is_active', true)->orderBy('sort_order')->get()
                : collect(),
        ])->title(__('dashboard.title').' — '.__('layout.brand'));
    }
}

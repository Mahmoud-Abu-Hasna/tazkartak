<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\PaymentMethod;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Countries extends Component
{
    /** vat_bps edit buffer, keyed by country id. */
    public array $vat = [];

    public function mount(): void
    {
        $this->vat = Country::pluck('vat_bps', 'id')->map(fn ($v) => (int) $v)->all();
    }

    public function toggleActive(int $id): void
    {
        $country = Country::findOrFail($id);
        $country->forceFill(['is_active' => ! $country->is_active])->save();
    }

    public function saveVat(int $id): void
    {
        $value = (int) ($this->vat[$id] ?? 0);
        abort_if($value < 0 || $value > 10000, 422);

        Country::whereKey($id)->update(['vat_bps' => $value]);
        session()->flash('admin_status', __('admin.saved'));
    }

    public function togglePaymentMethod(int $countryId, int $methodId): void
    {
        $country = Country::findOrFail($countryId);
        $pivot = $country->paymentMethods()->where('payment_methods.id', $methodId)->first();

        if ($pivot) {
            $country->paymentMethods()->updateExistingPivot($methodId, ['is_active' => ! $pivot->pivot->is_active]);
        } else {
            $country->paymentMethods()->attach($methodId, ['is_active' => true, 'sort_order' => 0]);
        }
    }

    public function render()
    {
        return view('livewire.admin.countries', [
            'countries' => Country::with('paymentMethods')->orderBy('sort_order')->get(),
            'methods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(),
        ])->title(__('admin.countries.title'));
    }
}

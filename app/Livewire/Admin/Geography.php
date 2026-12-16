<?php

namespace App\Livewire\Admin;

use App\Http\Middleware\SetLocale;
use App\Models\Country;
use App\Models\EventSector;
use App\Models\Listing;
use App\Models\Order;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Geography extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-geography';

    /** null = list only, 0 = creating, >0 = editing that country id. */
    public ?int $editingCountryId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->form = $this->blankForm();
    }

    protected function blankForm(): array
    {
        return [
            'code' => '',
            'name_ar' => '',
            'name_en' => '',
            'currency_code' => '',
            'currency_exponent' => 2,
            'vat_bps' => 0,
            'default_locale' => 'ar',
            'dial_code' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function createCountry(): void
    {
        $this->resetValidation();
        $this->form = $this->blankForm();
        $this->form['sort_order'] = ((int) Country::max('sort_order')) + 1;
        $this->editingCountryId = 0;
    }

    public function editCountry(int $id): void
    {
        $country = Country::findOrFail($id);
        $this->resetValidation();
        $this->form = [
            'code' => $country->code,
            'name_ar' => $country->name_ar,
            'name_en' => $country->name_en,
            'currency_code' => $country->currency_code,
            'currency_exponent' => (int) $country->currency_exponent,
            'vat_bps' => (int) $country->vat_bps,
            'default_locale' => $country->default_locale,
            'dial_code' => $country->dial_code ?? '',
            'sort_order' => (int) $country->sort_order,
            'is_active' => (bool) $country->is_active,
        ];
        $this->editingCountryId = $country->id;
    }

    public function cancelCountry(): void
    {
        $this->resetValidation();
        $this->form = $this->blankForm();
        $this->editingCountryId = null;
    }

    public function saveCountry(): void
    {
        $this->authorizeManage('manage-geography');
        abort_if($this->editingCountryId === null, 422);

        $this->form['code'] = strtoupper(trim((string) ($this->form['code'] ?? '')));
        $this->form['currency_code'] = strtoupper(trim((string) ($this->form['currency_code'] ?? '')));
        $this->form['dial_code'] = trim((string) ($this->form['dial_code'] ?? '')) ?: null;

        $data = $this->validate([
            'form.code' => ['required', 'string', 'size:2', 'alpha:ascii', Rule::unique('countries', 'code')->ignore($this->editingCountryId ?: null)],
            'form.name_ar' => ['required', 'string', 'max:255'],
            'form.name_en' => ['required', 'string', 'max:255'],
            'form.currency_code' => ['required', 'string', 'size:3', 'alpha:ascii'],
            'form.currency_exponent' => ['required', 'integer', 'min:0', 'max:4'],
            'form.vat_bps' => ['required', 'integer', 'min:0', 'max:10000'],
            'form.default_locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
            'form.dial_code' => ['nullable', 'string', 'max:8', 'regex:/^\+?\d+$/'],
            'form.sort_order' => ['required', 'integer', 'min:0'],
            'form.is_active' => ['boolean'],
        ])['form'];

        if ($this->editingCountryId > 0) {
            $existing = Country::findOrFail($this->editingCountryId);
            $changed = $data['currency_code'] !== $existing->currency_code
                || (int) $data['currency_exponent'] !== (int) $existing->currency_exponent;

            if ($changed && $this->countryHasFinancialData($existing)) {
                $this->addError('form.currency_code', __('admin.geography.currency_locked'));

                return;
            }
        }

        $data['currency_exponent'] = (int) $data['currency_exponent'];
        $data['vat_bps'] = (int) $data['vat_bps'];
        $data['sort_order'] = (int) $data['sort_order'];
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($this->editingCountryId === 0) {
            Country::create($data);
        } else {
            Country::findOrFail($this->editingCountryId)->update($data);
        }

        session()->flash('admin_status', __('admin.saved'));
        $this->cancelCountry();
    }

    /** True once the country has orders, listings (via its events) or priced sectors: currency is then immutable. */
    protected function countryHasFinancialData(Country $country): bool
    {
        return Order::where('country_id', $country->id)->exists()
            || Listing::whereHas('event', fn ($q) => $q->where('country_id', $country->id))->exists()
            || EventSector::whereNotNull('base_price_minor')
                ->whereHas('event', fn ($q) => $q->where('country_id', $country->id))->exists();
    }

    public function toggleCountryActive(int $id): void
    {
        $this->authorizeManage('manage-geography');
        $country = Country::findOrFail($id);
        $country->update(['is_active' => ! $country->is_active]);
        session()->flash('admin_status', __('admin.saved'));
    }

    public function render()
    {
        $countries = Country::withCount(['cities', 'venues'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $currencyLocked = $this->editingCountryId > 0
            && ($editing = Country::find($this->editingCountryId)) !== null
            && $this->countryHasFinancialData($editing);

        return view('livewire.admin.geography', [
            'currencyLocked' => $currencyLocked,
            'countries' => $countries,
            'supportedLocales' => SetLocale::SUPPORTED,
        ])->title(__('admin.geography.title'));
    }
}

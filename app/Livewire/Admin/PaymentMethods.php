<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\PaymentMethod;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class PaymentMethods extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-payment-methods';

    /** Per-country details a manual method may carry (pivot `config`). */
    public const CONFIG_FIELDS = [
        'bank_name', 'account_name', 'iban', 'whatsapp_number', 'instructions_ar', 'instructions_en',
    ];

    /** vat_bps edit buffer, keyed by country id. */
    public array $vat = [];

    /** Manual-method config edit buffer: $config[countryId][methodId][field]. */
    public array $config = [];

    public function mount(): void
    {
        $this->vat = Country::pluck('vat_bps', 'id')->map(fn ($v) => (int) $v)->all();

        foreach (Country::with('paymentMethods')->get() as $country) {
            foreach ($country->paymentMethods as $method) {
                if ($method->is_manual) {
                    $this->config[$country->id][$method->id] = $this->loadConfig($country, $method->code);
                }
            }
        }
    }

    /** @return array<string,string> every CONFIG_FIELDS key, '' when unset */
    protected function loadConfig(Country $country, string $code): array
    {
        $stored = $country->paymentMethodConfig($code);

        return collect(self::CONFIG_FIELDS)
            ->mapWithKeys(fn ($f) => [$f => (string) ($stored[$f] ?? '')])
            ->all();
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage('manage-payment-methods');
        $country = Country::findOrFail($id);
        $country->forceFill(['is_active' => ! $country->is_active])->save();
    }

    public function saveVat(int $id): void
    {
        $this->authorizeManage('manage-payment-methods');
        $value = (int) ($this->vat[$id] ?? 0);
        abort_if($value < 0 || $value > 10000, 422);

        Country::whereKey($id)->update(['vat_bps' => $value]);
        session()->flash('admin_status', __('admin.saved'));
    }

    public function togglePaymentMethod(int $countryId, int $methodId): void
    {
        $this->authorizeManage('manage-payment-methods');
        $country = Country::findOrFail($countryId);
        $pivot = $country->paymentMethods()->where('payment_methods.id', $methodId)->first();

        if ($pivot) {
            $country->paymentMethods()->updateExistingPivot($methodId, ['is_active' => ! $pivot->pivot->is_active]);
        } else {
            $country->paymentMethods()->attach($methodId, ['is_active' => true, 'sort_order' => 0]);
        }

        $method = PaymentMethod::find($methodId);
        if ($method?->is_manual && ! isset($this->config[$countryId][$methodId])) {
            $this->config[$countryId][$methodId] = $this->loadConfig($country, $method->code);
        }
    }

    /** Persist a manual method's per-country details onto the country_payment_method pivot. */
    public function saveConfig(int $countryId, int $methodId): void
    {
        $this->authorizeManage('manage-payment-methods');
        $country = Country::findOrFail($countryId);
        $method = PaymentMethod::findOrFail($methodId);
        abort_unless($method->is_manual, 422);
        abort_unless($country->paymentMethods()->where('payment_methods.id', $methodId)->exists(), 422);

        $this->validate([
            "config.$countryId.$methodId.bank_name" => ['nullable', 'string', 'max:120'],
            "config.$countryId.$methodId.account_name" => ['nullable', 'string', 'max:120'],
            "config.$countryId.$methodId.iban" => ['nullable', 'string', 'max:64'],
            "config.$countryId.$methodId.whatsapp_number" => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{6,20}$/'],
            "config.$countryId.$methodId.instructions_ar" => ['nullable', 'string', 'max:2000'],
            "config.$countryId.$methodId.instructions_en" => ['nullable', 'string', 'max:2000'],
        ]);

        $input = $this->config[$countryId][$methodId] ?? [];
        $clean = collect(self::CONFIG_FIELDS)
            ->mapWithKeys(fn ($f) => [$f => trim((string) ($input[$f] ?? ''))])
            ->all();

        $country->paymentMethods()->updateExistingPivot($methodId, ['config' => json_encode($clean, JSON_UNESCAPED_UNICODE)]);
        session()->flash('admin_status', __('admin.saved'));
    }

    public function render()
    {
        return view('livewire.admin.payment-methods', [
            'countries' => Country::with('paymentMethods')->orderBy('sort_order')->get(),
            'methods' => PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(),
            'configFields' => self::CONFIG_FIELDS,
        ])->title(__('admin.payment_methods.title'));
    }
}

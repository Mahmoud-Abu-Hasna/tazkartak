<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\Coupon;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin CRUD for discount coupons. Semantics mirror Coupon::reasonInvalidFor / discountFor:
 * percent => value 1..100; fixed => value in MINOR units of `currency`; min_subtotal_minor in
 * minor units. Admins type MAJOR units; they are converted with the currency's exponent via
 * string math (no floats). redeemed_count is display-only and never written from here.
 */
#[Layout('components.layouts.admin')]
class Coupons extends Component
{
    use Concerns\RequiresPermission;

    protected string $permission = 'view-coupons';
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $code = '';
    public string $type = Coupon::TYPE_PERCENT;
    /** percent: whole number 1..100; fixed: major units (e.g. "50.00"). */
    public string $value = '';
    public string $currency = '';
    /** Major units, optional. */
    public string $min_subtotal = '';
    public string $starts_at = '';
    public string $expires_at = '';
    public string $max_redemptions = '';
    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $c = Coupon::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $c->id;
        $this->code = $c->code;
        $this->type = $c->type;
        $this->currency = (string) $c->currency;
        $this->value = $c->type === Coupon::TYPE_FIXED
            ? self::minorToMajor((int) $c->value, (string) $c->currency)
            : (string) $c->value;
        $this->min_subtotal = $c->min_subtotal_minor
            ? self::minorToMajor((int) $c->min_subtotal_minor, (string) $c->currency)
            : '';
        $this->starts_at = $c->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->expires_at = $c->expires_at?->format('Y-m-d\TH:i') ?? '';
        $this->max_redemptions = $c->max_redemptions === null ? '' : (string) $c->max_redemptions;
        $this->is_active = (bool) $c->is_active;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage('manage-coupons');
        $c = Coupon::findOrFail($id);
        $c->forceFill(['is_active' => ! $c->is_active])->save();
        session()->flash('admin_status', __('admin.saved'));
    }

    public function save(): void
    {
        $this->authorizeManage('manage-coupons');
        $this->code = strtoupper(trim($this->code));
        $this->value = trim($this->value);
        $this->min_subtotal = trim($this->min_subtotal);
        $this->currency = strtoupper(trim($this->currency));

        $currencies = Country::query()->pluck('currency_code')->map(fn ($c) => strtoupper($c))->unique()->values()->all();
        $needsCurrency = $this->type === Coupon::TYPE_FIXED || $this->min_subtotal !== '';

        $this->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($this->editingId)],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED])],
            'value' => $this->type === Coupon::TYPE_PERCENT
                ? ['required', 'integer', 'between:1,100']
                : ['required', 'regex:/^\d+(\.\d+)?$/'],
            'currency' => [$needsCurrency ? 'required' : 'nullable', Rule::in($currencies)],
            'min_subtotal' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', $this->starts_at !== '' ? 'after:starts_at' : 'date'],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
        ]);

        $currency = $this->currency !== '' ? $this->currency : null;
        $valueMinor = (int) $this->value;
        $minMinor = null;

        if ($this->type === Coupon::TYPE_FIXED) {
            $valueMinor = self::majorToMinor($this->value, $currency);
            if ($valueMinor === null || $valueMinor < 1 || $valueMinor > 4294967295) {
                $this->addError('value', __('admin.coupons.invalid_amount'));

                return;
            }
        }
        if ($this->min_subtotal !== '') {
            $minMinor = self::majorToMinor($this->min_subtotal, $currency);
            if ($minMinor === null || $minMinor > 4294967295) {
                $this->addError('min_subtotal', __('admin.coupons.invalid_amount'));

                return;
            }
            $minMinor = $minMinor > 0 ? $minMinor : null;
        }

        $data = [
            'code' => $this->code,
            'type' => $this->type,
            'value' => $valueMinor,
            'currency' => $currency,
            'min_subtotal_minor' => $minMinor,
            'starts_at' => $this->starts_at !== '' ? $this->starts_at : null,
            'expires_at' => $this->expires_at !== '' ? $this->expires_at : null,
            'max_redemptions' => $this->max_redemptions !== '' ? (int) $this->max_redemptions : null,
            'is_active' => $this->is_active,
        ];

        // redeemed_count is deliberately absent: display only.
        if ($this->editingId) {
            Coupon::findOrFail($this->editingId)->fill($data)->save();
        } else {
            Coupon::create($data);
        }

        session()->flash('admin_status', __('admin.saved'));
        $this->resetForm();
    }

    /** "12.5" in SAR => 1250. Null when more fractional digits than the currency allows. */
    public static function majorToMinor(string $major, ?string $currency): ?int
    {
        $exp = $currency ? Money::of(0, $currency)->exponent() : 2;
        [$whole, $frac] = array_pad(explode('.', $major, 2), 2, '');
        if (strlen($frac) > $exp) {
            return null;
        }

        return (int) ($whole.str_pad($frac, $exp, '0'));
    }

    public static function minorToMajor(int $minor, string $currency): string
    {
        $exp = $currency !== '' ? Money::of(0, $currency)->exponent() : 2;
        if ($exp === 0) {
            return (string) $minor;
        }
        $s = str_pad((string) $minor, $exp + 1, '0', STR_PAD_LEFT);

        return substr($s, 0, -$exp).'.'.substr($s, -$exp);
    }

    protected function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'code', 'value', 'currency', 'min_subtotal', 'starts_at', 'expires_at', 'max_redemptions']);
        $this->type = Coupon::TYPE_PERCENT;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.coupons', [
            'coupons' => Coupon::query()->latest('id')->paginate(20),
            'currencies' => Country::query()->orderBy('sort_order')->pluck('currency_code')->map(fn ($c) => strtoupper($c))->unique()->values()->all(),
        ])->title(__('admin.coupons.title'));
    }
}

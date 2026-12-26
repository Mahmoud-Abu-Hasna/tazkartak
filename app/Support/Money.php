<?php

namespace App\Support;

use InvalidArgumentException;
use NumberFormatter;
use Stringable;

/**
 * Immutable money value object.
 *
 * Amounts are ALWAYS stored and passed as integer **minor units** (e.g. halalas, fils)
 * together with an ISO-4217 currency code. Never use floats for money anywhere in the app.
 */
final class Money implements Stringable
{
    public function __construct(
        public readonly int $minor,
        public readonly string $currency,
    ) {
        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException("Invalid currency code: {$currency}");
        }
    }

    public static function of(int $minor, string $currency): self
    {
        return new self($minor, strtoupper($currency));
    }

    public static function zero(string $currency): self
    {
        return new self(0, strtoupper($currency));
    }

    /** Never combine amounts of different currencies. */
    private function assertSameCurrency(Money $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException("Currency mismatch: {$this->currency} vs {$other->currency}.");
        }
    }

    public function plus(Money $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor + $other->minor, $this->currency);
    }

    public function minus(Money $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor - $other->minor, $this->currency);
    }

    /** Multiply by an integer quantity (e.g. ticket count). */
    public function times(int $quantity): self
    {
        return new self($this->minor * $quantity, $this->currency);
    }

    /**
     * Apply an integer basis-points rate (e.g. VAT 1500 bps = 15%), rounding half-up.
     * Returns the rate portion only (not the total).
     */
    public function percentageBps(int $bps): self
    {
        return new self(intdiv($this->minor * $bps + 5000, 10000), $this->currency);
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    /** ISO-4217 minor-unit exponents that differ from the default of 2 (Gulf + common). */
    private const EXPONENTS = [
        'KWD' => 3, 'BHD' => 3, 'OMR' => 3, 'TND' => 3, 'JOD' => 3, 'LYD' => 3, 'IQD' => 3,
        'JPY' => 0, 'KRW' => 0,
    ];

    /** Minor-unit exponent for this currency (SAR/AED/QAR = 2, KWD/BHD/OMR = 3, …). */
    public function exponent(): int
    {
        return self::EXPONENTS[$this->currency] ?? 2;
    }

    /** Minor units → major units as a float, for formatting only (never for math). */
    private function toMajor(): float
    {
        return $this->minor / (10 ** $this->exponent());
    }

    /** Localized currency string, e.g. "٣٥٠٫٠٠ ر.س." (ar) or "SAR 350.00" (en). */
    public function format(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (class_exists(NumberFormatter::class)) {
            // Force Western (Latin) digits even under `ar` — ICU's Arabic locale
            // otherwise defaults to Eastern Arabic-Indic numerals (٠١٢٣). The
            // Arabic currency symbol and RTL marks are preserved.
            $fmt = new NumberFormatter($locale.'@currency='.$this->currency.';numbers=latn', NumberFormatter::CURRENCY);

            return $fmt->formatCurrency($this->toMajor(), $this->currency);
        }

        return number_format($this->toMajor(), $this->exponent()).' '.$this->currency;
    }

    public function __toString(): string
    {
        return $this->format();
    }
}

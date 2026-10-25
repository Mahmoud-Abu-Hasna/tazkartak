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

    /** Minor units → major units as a float, for formatting only (never for math). */
    private function toMajor(int $exponent = 2): float
    {
        return $this->minor / (10 ** $exponent);
    }

    /** Localized currency string, e.g. "٣٥٠٫٠٠ ر.س." (ar) or "SAR 350.00" (en). */
    public function format(?string $locale = null, int $exponent = 2): string
    {
        $locale ??= app()->getLocale();

        if (class_exists(NumberFormatter::class)) {
            $fmt = new NumberFormatter($locale.'@currency='.$this->currency, NumberFormatter::CURRENCY);

            return $fmt->formatCurrency($this->toMajor($exponent), $this->currency);
        }

        return number_format($this->toMajor($exponent), $exponent).' '.$this->currency;
    }

    public function __toString(): string
    {
        return $this->format();
    }
}

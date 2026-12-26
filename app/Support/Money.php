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

    /** Localized currency string, e.g. "ر.س. 350" (ar, symbol left) or "350 SAR" (en, symbol right). */
    public function format(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (class_exists(NumberFormatter::class)) {
            // Currency symbol (e.g. "ر.س.", "SAR") in the requested locale.
            $cur = new NumberFormatter($locale.'@currency='.$this->currency.';numbers=latn', NumberFormatter::CURRENCY);
            $symbol = $cur->getSymbol(NumberFormatter::CURRENCY_SYMBOL);

            // Amount only, Western (Latin) digits even under `ar` (ICU would
            // otherwise use Arabic-Indic ٠١٢٣), with insignificant fractional
            // zeros dropped ("350" not "350.00") up to the currency's exponent.
            $num = new NumberFormatter($locale.'@numbers=latn', NumberFormatter::DECIMAL);
            $num->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $num->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $this->exponent());
            $amount = $num->format($this->toMajor());
        } else {
            // Fallback (no intl): ISO code as symbol, exponent digits, zeros trimmed.
            $symbol = $this->currency;
            $amount = number_format($this->toMajor(), $this->exponent());
            if (str_contains($amount, '.')) {
                $amount = rtrim(rtrim($amount, '0'), '.');
            }
        }

        // We place the symbol ourselves, so strip any bidi control marks ICU
        // bakes into the Arabic symbol (it appends an RLM).
        $symbol = trim($symbol, "\u{200E}\u{200F}\u{061C}\u{00A0} ");

        // Placement: Arabic → symbol on the LEFT (symbol first); English/other
        // LTR → symbol on the RIGHT (amount first). Wrap in a Left-to-Right
        // Isolate (U+2066 … U+2069) so the visual order is deterministic whether
        // the surrounding text runs RTL or LTR.
        $token = str_starts_with($locale, 'ar')
            ? $symbol."\u{00A0}".$amount
            : $amount."\u{00A0}".$symbol;

        return "\u{2066}".$token."\u{2069}";
    }

    public function __toString(): string
    {
        return $this->format();
    }
}

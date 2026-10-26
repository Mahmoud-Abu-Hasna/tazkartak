<?php

namespace App\Services\Payments;

/**
 * Outcome of a server-side callback verification. `amountMinor`/`currency` are what
 * the gateway confirms it captured — the caller must reconcile them against the
 * order's own server-computed total before trusting a payment.
 */
final class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $reference,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly array $raw = [],
    ) {}
}

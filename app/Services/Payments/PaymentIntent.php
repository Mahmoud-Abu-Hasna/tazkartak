<?php

namespace App\Services\Payments;

/** The result of starting a payment: where to send the buyer and our reference. */
final class PaymentIntent
{
    public function __construct(
        public readonly string $reference,
        public readonly string $redirectUrl,
    ) {}
}

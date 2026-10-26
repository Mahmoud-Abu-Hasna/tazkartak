<?php

namespace App\Services\Payments;

use App\Models\Order;

interface PaymentGateway
{
    /** Start a payment for an order and return where to send the buyer. */
    public function initiate(Order $order, string $methodCode): PaymentIntent;

    /**
     * Verify a gateway callback/return SERVER-SIDE. Implementations must confirm the
     * payment with the gateway (not trust the browser payload) and report the amount
     * the gateway actually captured so the caller can reconcile it with the order.
     */
    public function verify(Order $order, array $payload): PaymentResult;
}

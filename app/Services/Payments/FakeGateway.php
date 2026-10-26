<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * Local/sandbox gateway with no external calls. It still models the important
 * security property: the return payload is signed, and verification recomputes the
 * expected signature server-side and reports the order's own total — never an amount
 * taken from the (spoofable) browser payload.
 */
class FakeGateway implements PaymentGateway
{
    public function initiate(Order $order, string $methodCode): PaymentIntent
    {
        $reference = 'FAKE-'.$order->order_number;

        // Stands in for the hosted payment page redirect; the `sig` is our own HMAC so
        // a tampered return is rejected in verify() (server-side).
        $redirect = route('checkout.callback', [
            'order' => $order->id,
            'ref' => $reference,
            'sig' => $this->signature($order, $reference),
        ]);

        return new PaymentIntent($reference, $redirect);
    }

    public function verify(Order $order, array $payload): PaymentResult
    {
        $reference = (string) ($payload['ref'] ?? '');
        $ok = isset($payload['sig'])
            && hash_equals($this->signature($order, $reference), (string) $payload['sig']);

        return new PaymentResult(
            success: $ok,
            reference: $reference,
            // Authoritative amount is the order's own server-computed total.
            amountMinor: $order->total_minor,
            currency: $order->currency,
            raw: ['driver' => 'fake', 'verified' => $ok],
        );
    }

    protected function signature(Order $order, string $reference): string
    {
        return hash_hmac(
            'sha256',
            implode('|', [$order->id, $reference, $order->total_minor, $order->currency]),
            (string) config('app.key'),
        );
    }
}

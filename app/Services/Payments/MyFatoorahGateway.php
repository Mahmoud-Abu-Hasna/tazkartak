<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * MyFatoorah sandbox driver. initiate() creates a hosted payment and returns its URL;
 * verify() re-queries the invoice status server-side (never trusting the browser) and
 * reports the captured amount for the caller to reconcile against the order total.
 */
class MyFatoorahGateway implements PaymentGateway
{
    protected function client()
    {
        $token = config('services.myfatoorah.token');

        if (! $token) {
            throw new RuntimeException('MyFatoorah token is not configured.');
        }

        return Http::baseUrl(rtrim(config('services.myfatoorah.base_url'), '/'))
            ->withToken($token)
            ->acceptJson()
            ->asJson();
    }

    public function initiate(Order $order, string $methodCode): PaymentIntent
    {
        $response = $this->client()->post('/v2/SendPayment', [
            'CustomerName' => $order->buyer?->name ?? 'Customer',
            'InvoiceValue' => $this->minorToDecimal($order->total_minor, $this->exponent($order)),
            'DisplayCurrencyIso' => $order->currency,
            'CustomerReference' => $order->order_number, // binds the invoice to THIS order
            'CallBackUrl' => route('checkout.callback', ['order' => $order->id]),
            'ErrorUrl' => route('checkout.callback', ['order' => $order->id, 'error' => 1]),
        ])->throw()->json();

        return new PaymentIntent(
            reference: (string) ($response['Data']['InvoiceId'] ?? ''),
            redirectUrl: (string) ($response['Data']['InvoiceURL'] ?? ''),
        );
    }

    public function verify(Order $order, array $payload): PaymentResult
    {
        $key = $payload['paymentId'] ?? $payload['Id'] ?? $payload['ref'] ?? null;

        $data = $this->client()->post('/v2/GetPaymentStatus', [
            'Key' => $key,
            'KeyType' => 'PaymentId',
        ])->throw()->json('Data', []);

        // The invoice MUST belong to this order — otherwise one paid invoice could
        // be replayed against any other order of the same amount (see review H1).
        $belongsToOrder = (string) ($data['CustomerReference'] ?? '') === $order->order_number;
        $paid = ($data['InvoiceStatus'] ?? null) === 'Paid';

        $capturedMinor = $this->decimalToMinor((string) ($data['InvoiceValue'] ?? '0'), $this->exponent($order));

        return new PaymentResult(
            success: $paid && $belongsToOrder,
            reference: (string) ($data['InvoiceId'] ?? $key),
            amountMinor: $capturedMinor,
            // NOTE: MyFatoorah returns InvoiceValue in the ACCOUNT base currency, and
            // InvoiceDisplayValue is a formatted string, not a currency field. The
            // caller also reconciles amountMinor === order total; confirm the base vs
            // display currency behaviour against the sandbox before go-live.
            currency: $order->currency,
            raw: $data,
        );
    }

    protected function exponent(Order $order): int
    {
        return (int) ($order->country?->currency_exponent ?? 2);
    }

    /** Integer minor units → a plain decimal string (no float), e.g. 174487,2 → "1744.87". */
    protected function minorToDecimal(int $minor, int $exponent): string
    {
        if ($exponent <= 0) {
            return (string) $minor;
        }

        $factor = 10 ** $exponent;

        return intdiv($minor, $factor).'.'.str_pad((string) ($minor % $factor), $exponent, '0', STR_PAD_LEFT);
    }

    /** Parse a decimal string to integer minor units without floats. */
    protected function decimalToMinor(string $value, int $exponent): int
    {
        $parts = explode('.', trim($value), 2);
        $whole = (int) ($parts[0] === '' ? '0' : $parts[0]);
        $frac = str_pad(substr($parts[1] ?? '', 0, $exponent), $exponent, '0', STR_PAD_LEFT);

        return $whole * (10 ** $exponent) + (int) ($frac === '' ? '0' : $frac);
    }
}

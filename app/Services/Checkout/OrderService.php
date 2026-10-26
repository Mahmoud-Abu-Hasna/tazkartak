<?php

namespace App\Services\Checkout;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** How long a seat hold lasts before the pending order expires. */
    public const RESERVATION_MINUTES = 10;

    /**
     * Reserve a listing for a buyer: reuse their live pending order for it, else create
     * one with server-computed amounts (client never supplies a price). Returns the order.
     *
     * @throws \DomainException when the listing cannot be bought by this user
     */
    public function reserve(Listing $listing, User $buyer): Order
    {
        if ($listing->status !== Listing::STATUS_ACCEPTED) {
            throw new \DomainException('This listing is not available for sale.');
        }

        if ((int) $listing->seller_id === (int) $buyer->id) {
            throw new \DomainException('You cannot buy your own listing.');
        }

        // Reuse an existing, un-expired pending order for the same listing + buyer.
        $existing = Order::where('buyer_id', $buyer->id)
            ->where('status', Order::STATUS_PENDING)
            ->where('reserved_until', '>', now())
            ->whereHas('items', fn ($q) => $q->where('listing_id', $listing->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        // Don't let a second buyer reserve a listing someone else is actively holding.
        $heldByOther = Order::where('status', Order::STATUS_PENDING)
            ->where('buyer_id', '!=', $buyer->id)
            ->where('reserved_until', '>', now())
            ->whereHas('items', fn ($q) => $q->where('listing_id', $listing->id))
            ->exists();

        if ($heldByOther) {
            throw new \DomainException('This listing is currently reserved by another buyer.');
        }

        $listing->loadMissing('event.country');
        $country = $listing->event->country;
        $currency = $listing->currency;

        // All amounts integer minor units, computed here — never from the client.
        $quantity = (int) $listing->quantity;
        $subtotal = (int) $listing->price_minor * $quantity;
        $feeBps = (int) config('app.service_fee_bps', 500);
        $vatBps = (int) ($country?->vat_bps ?? 0);
        $serviceFee = intdiv($subtotal * $feeBps, 10000);
        $vat = intdiv($serviceFee * $vatBps, 10000);
        $total = $subtotal + $serviceFee + $vat;

        return DB::transaction(function () use ($listing, $buyer, $country, $currency, $quantity, $subtotal, $serviceFee, $vat, $total) {
            $order = Order::create([
                'order_number' => 'TK-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'buyer_id' => $buyer->id,
                'country_id' => $country?->id,
                'currency' => $currency,
                'subtotal_minor' => $subtotal,
                'vat_minor' => $vat,
                'service_fee_minor' => $serviceFee,
                'total_minor' => $total,
                'status' => Order::STATUS_PENDING,
                'reserved_until' => now()->addMinutes(self::RESERVATION_MINUTES),
            ]);

            $order->items()->create([
                'listing_id' => $listing->id,
                'seller_id' => $listing->seller_id,
                'quantity' => $quantity,
                'unit_price_minor' => (int) $listing->price_minor,
                'line_total_minor' => $subtotal,
                'currency' => $currency,
            ]);

            return $order;
        });
    }
}

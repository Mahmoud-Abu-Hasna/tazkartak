<?php

namespace App\Services\Checkout;

use App\Models\Coupon;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** How long a seat hold lasts before the pending order expires. */
    public const RESERVATION_MINUTES = 10;

    /** DomainException message when the event is past its checkout grace window. */
    public const EVENT_PASSED = 'event_passed';

    /**
     * Server-side price breakdown for a listing line — the single source of truth for
     * what a buyer pays. Ticket subtotal − coupon discount + platform service fee + VAT
     * charged on that fee. All integer minor units; the client never supplies any of
     * these (the discount is derived server-side from a validated Coupon).
     *
     * @return array{subtotal:int, discount:int, service_fee:int, vat:int, total:int}
     */
    public static function priceBreakdown(int $unitPriceMinor, int $quantity, int $vatBps, int $discountMinor = 0): array
    {
        $subtotal = $unitPriceMinor * $quantity;
        $discount = max(0, min($discountMinor, $subtotal)); // never below zero
        $net = $subtotal - $discount;
        $feeBps = (int) config('app.service_fee_bps', 500);
        $serviceFee = intdiv($net * $feeBps, 10000);
        $vat = intdiv($serviceFee * $vatBps, 10000);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'service_fee' => $serviceFee,
            'vat' => $vat,
            'total' => $net + $serviceFee + $vat,
        ];
    }

    /**
     * Re-price a pending order after a coupon is applied or cleared. Amounts are
     * recomputed server-side from the order's own line and persisted so the gateway
     * is initiated with — and the callback reconciles against — the updated total.
     */
    public function reprice(Order $order, ?Coupon $coupon): void
    {
        $item = $order->items()->first();
        $vatBps = (int) ($order->country?->vat_bps ?? 0);
        $subtotal = (int) $item->unit_price_minor * (int) $item->quantity;

        $discount = $coupon ? $coupon->discountFor($subtotal, $order->currency) : 0;
        $bd = self::priceBreakdown((int) $item->unit_price_minor, (int) $item->quantity, $vatBps, $discount);

        $order->forceFill([
            'coupon_code' => $discount > 0 ? $coupon->code : null,
            'discount_minor' => $bd['discount'],
            'service_fee_minor' => $bd['service_fee'],
            'vat_minor' => $bd['vat'],
            'total_minor' => $bd['total'],
        ])->save();
    }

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

        // No new purchase once the event is past its in-progress grace window.
        $listing->loadMissing('event');
        if ($listing->event?->checkoutWindowClosed()) {
            throw new \DomainException(self::EVENT_PASSED);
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

        // A manual payment already awaits review for this buyer + listing (even if its hold has
        // lapsed and not yet auto-expired): no fresh reservation, so no resubmit-junk-proof loop.
        $hasPendingReview = Order::where('buyer_id', $buyer->id)
            ->where('status', Order::STATUS_PENDING)
            ->whereHas('items', fn ($q) => $q->where('listing_id', $listing->id))
            ->whereHas('payments', fn ($q) => $q->where('status', Payment::STATUS_PENDING_REVIEW))
            ->exists();

        if ($hasPendingReview) {
            throw new \DomainException('A payment for this listing is already awaiting review.');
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
        ['subtotal' => $subtotal, 'service_fee' => $serviceFee, 'vat' => $vat, 'total' => $total]
            = self::priceBreakdown((int) $listing->price_minor, $quantity, (int) ($country?->vat_bps ?? 0));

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

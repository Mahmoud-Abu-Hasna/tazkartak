<?php

return [
    'title' => 'Checkout',
    'hold_prefix' => 'Your seats are held for',
    'hold_suffix' => 'minutes — complete payment before time runs out.',
    'hold_expired' => 'Your seat hold has expired. Please try again.',
    'recipient' => 'Recipient details',
    'payment' => 'Payment method',
    'encrypted' => '256-bit encryption',
    'subtotal' => 'Tickets subtotal',
    'service_fee' => 'Service fee',
    'vat' => 'VAT',
    'total' => 'Total',
    'pay' => 'Pay now',
    'expired' => 'Your seat hold has expired.',
    'paid' => 'Payment successful! Your ticket is protected by the Tazkartak guarantee until you attend.',
    'failed' => 'We could not confirm the payment. You have not been charged. Please try again.',
    'unfulfilled' => 'The ticket was no longer available, so your payment is being refunded in full.',
    'unavailable' => 'This ticket is not available for purchase right now.',

    // Stepper
    'step1' => 'Select tickets',
    'step2' => 'Cart & payment',
    'step3' => 'Confirm booking',
    'back_to_events' => 'Back to events',

    // Hold
    'hold_badge' => 'Temporary exclusive hold',

    // Recipient / digital delivery
    'digital_delivery' => 'Recipient & digital delivery',
    'delivery_title' => 'Instant, verified delivery',
    'delivery_desc' => 'Your ticket lands in your account the moment payment is confirmed, with an instant notification.',
    'phone_hint' => "We'll text a link to activate your ticket.",
    'email_hint' => 'For your receipt and booking details.',

    // Payment
    'payment_secure' => 'All transactions are encrypted via a trusted payment gateway.',
    'redirect_note' => "You'll complete payment securely on the provider's page.",
    'method_desc' => [
        'mada' => 'Direct, secure payment with no extra fees',
        'visa_mastercard' => 'Visa & Mastercard, local and international',
        'apple_pay' => 'One-tap payment on your Apple devices',
        'tabby' => 'Split your purchase into instalments',
        'tamara' => 'Flexible instalment payment options',
    ],
    'method_badge' => [
        'mada' => 'mada',
        'visa_mastercard' => 'VISA · MC',
        'apple_pay' => 'Pay',
        'tabby' => 'tabby',
        'tamara' => 'tamara',
    ],

    // Summary
    'seat_details' => 'Selected seat details',
    'discount' => 'Discount',
    'total_note' => 'Incl. all fees & VAT',

    // Coupon
    'coupon_label' => 'Discount or coupon code',
    'coupon_placeholder' => 'Enter code',
    'coupon_apply' => 'Apply',
    'coupon_remove' => 'Remove',
    'coupon_applied' => 'Applied :code',
    'coupon_saved' => 'You saved :amount',
    'coupon_required' => 'Enter a discount code.',
    'coupon_not_found' => 'This code is not valid.',
    'coupon_invalid' => 'This code is not valid.',
    'coupon_expired' => 'This code has expired.',
    'coupon_used_up' => 'This code has been fully redeemed.',
    'coupon_currency' => 'This code does not apply to this currency.',
    'coupon_min' => 'Your order does not meet this code’s minimum.',

    // Support
    'support_title' => 'Questions about your booking?',
    'support_desc' => 'Our team is available around the clock via live support.',
    'support_cta' => 'Contact support',
];

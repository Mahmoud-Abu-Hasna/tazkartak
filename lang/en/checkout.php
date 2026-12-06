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
    'event_passed' => 'This event has already taken place, so tickets can no longer be purchased.',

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

    // Manual (offline) payment methods
    'submit_manual' => 'Submit payment request',
    'manual_note' => 'Our team will confirm receipt of your payment, then your ticket is secured. Track the status in your dashboard.',
    'manual_submitted' => 'Your request was received and is awaiting payment confirmation from our team.',
    'manual_not_configured' => 'This payment method is not set up for your country right now. Choose another method.',
    'bank_title' => 'Bank transfer details',
    'bank_name' => 'Bank name',
    'account_name' => 'Account holder',
    'iban' => 'IBAN',
    'transfer_amount' => 'Amount to transfer',
    'proof_label' => 'Upload your transfer receipt',
    'proof_optional_label' => 'Payment proof (optional)',
    'proof_hint' => 'JPG, PNG or WEBP image, up to 4 MB.',
    'whatsapp_title' => 'Pay via WhatsApp',
    'whatsapp_open' => 'Chat with us on WhatsApp',
    'whatsapp_confirm' => 'I confirm I will complete the payment via WhatsApp.',
    'whatsapp_message' => 'Hello, I would like to pay for order :order, amount :amount.',
    'manual_cap' => 'You already have the maximum number of payment requests awaiting confirmation. Please wait for them to be reviewed.',
    'manual_already_pending' => 'You already have a payment request awaiting confirmation for this ticket.',
    'online_in_flight' => 'An online payment is already in progress for this order. Please complete or wait for it to expire.',
    'manual_failed' => 'We could not submit your payment request. Please try again.',
];

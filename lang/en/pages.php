<?php

return [
    'tabs' => [
        'about' => 'About us',
        'faq' => 'FAQ',
        'contact' => 'Contact us',
    ],

    'about' => [
        'badge' => 'The trusted ticket-resale platform in the Gulf',
        'title' => 'About us & our vision',
        'subtitle' => 'We are redefining ticket trading in the Gulf with absolute safety — ending the black market and fraud through a full financial guarantee and official delivery.',
        'pillars_eyebrow' => 'The security system',
        'pillars_title' => 'The trust pillars that make the difference',
        'pillars' => [
            ['icon' => 'verified', 'title' => 'Ticket authenticity check', 'desc' => 'Every ticket is verified against its official source before the sale completes, and old codes are voided to prevent duplication.'],
            ['icon' => 'lock_clock', 'title' => 'Escrow (held funds)', 'desc' => 'We hold the ticket value in a neutral account; the seller is never paid until your successful entry is confirmed.'],
            ['icon' => 'bolt', 'title' => 'Instant digital delivery', 'desc' => 'Receive the ticket in your digital wallet right after purchase, officially transferred into your name.'],
        ],
        'stats' => [
            ['value' => '350,000+', 'label' => 'tickets safely traded'],
            ['value' => '100%', 'label' => 'guaranteed event entry'],
            ['value' => '0', 'label' => 'forged or duplicate tickets'],
            ['value' => '24/7', 'label' => 'round-the-clock support'],
        ],
        'terms_title' => 'Terms & guarantee charter',
        'buyer_title' => 'Buyer rights',
        'buyer' => [
            'Receive the official e-ticket immediately after payment.',
            'The seat and category match exactly what you saw at purchase.',
            'Full, immediate refund if the event is cancelled or the ticket fails at the gate.',
        ],
        'seller_title' => 'Seller rules',
        'seller' => [
            'Only the original ticket as a PDF is accepted — no images or screenshots.',
            'Funds stay held until the buyer’s attendance is confirmed, then paid out within 48 business hours.',
            'Using or reselling the ticket outside the platform after the sale incurs a 120% fine of its value, plus suspension.',
        ],
        'refund_title' => 'Refund policy',
        'refund' => [
            'Cancelled event: automatic full refund to your payment method, no fees.',
            'Postponed event: the ticket stays valid for the new date, or an instant refund on request.',
            'Bank refunds are processed within 3–5 business days at most.',
        ],
    ],

    'faq' => [
        'title' => 'Frequently asked questions',
        'subtitle' => 'Full answers on buying, selling, the financial guarantee and event entry.',
        'search_ph' => 'Search by keyword (refund, barcode, fee, sell)…',
        'filter_label' => 'Category',
        'no_results' => 'No results match your search. Try different words.',
        'cats' => [
            'all' => 'All',
            'purchase' => 'Buying tickets',
            'sale' => 'Selling tickets',
            'guarantee' => 'Guarantee & refunds',
            'security' => 'Account & security',
        ],
        'items' => [
            ['cat' => 'guarantee', 'q' => 'How do you guarantee the ticket is valid and I get 100% entry?', 'a' => 'We verify the barcode and its official source automatically when the ticket is listed, and hold its value in neutral escrow that is only released to the seller after the event and confirmation of your successful entry.'],
            ['cat' => 'sale', 'q' => 'When are my ticket-sale funds transferred to my bank account?', 'a' => 'Your earnings are transferred to your bank account (IBAN) within 24 to 48 business hours at most after the event ends successfully and the buyer’s entry is confirmed.'],
            ['cat' => 'guarantee', 'q' => 'What happens if the event is cancelled or postponed?', 'a' => 'If cancelled, the full amount is refunded immediately to your payment method with no fees. If postponed, your ticket stays valid for the new date, or you can request an instant refund.'],
            ['cat' => 'sale', 'q' => 'Can I sell a ticket as an image or screenshot?', 'a' => 'No. Only original PDF files issued by the organiser are accepted; images and screenshots are rejected automatically to protect the buyer and keep the barcode valid.'],
            ['cat' => 'purchase', 'q' => 'What fees does the platform charge?', 'a' => 'For buyers: a small service fee shown clearly before payment, covering verification and the guarantee. For sellers: listing is free, and a competitive commission is taken only when the sale completes.'],
            ['cat' => 'security', 'q' => 'What do I do if I face a problem at the entry gate?', 'a' => 'Contact support immediately via the hotline or WhatsApp; our team provides an instant equal-or-better replacement ticket, or refunds the full amount with compensation.'],
        ],
        'help_title' => 'Didn’t find an answer?',
        'help_desc' => 'Our support team is available around the clock and replies within minutes.',
        'help_cta' => 'Contact support',
    ],

    'contact' => [
        'title' => 'Contact us & support channels',
        'subtitle' => 'Our customer-care team is available 24/7 to answer your questions and resolve any entry issue.',
        'form_title' => 'Send your enquiry or request',
        'form_desc' => 'Fill in the details and your request is routed to the right specialist immediately.',
        'name' => 'Full name',
        'email' => 'Email address',
        'phone' => 'Phone number',
        'subject' => 'Request subject',
        'subject_ph' => 'Choose a subject…',
        'message' => 'Message details',
        'message_ph' => 'Describe your enquiry in detail (order number, event, gate…)',
        'send' => 'Send message',
        'subjects' => [
            'gate' => 'Urgent problem at the gate of a live event',
            'payout' => 'Question about a seller payout',
            'refund' => 'Refund or cancellation request',
            'report' => 'Report a non-compliant ticket',
            'general' => 'General enquiry & suggestion',
        ],
        'priority_high' => 'Top priority — our field emergency team will contact you within minutes.',
        'priority_normal' => 'Your request is received — support will reply in under 15 minutes.',
        'success' => 'Your request was sent successfully, reference :ref.',
        'channels_whatsapp' => 'Instant WhatsApp support',
        'channels_whatsapp_desc' => 'Chat directly with our operations team for any entry emergency.',
        'channels_phone' => 'Toll-free unified number',
        'channels_phone_desc' => 'Available around the clock across the Gulf networks.',
        'channels_email' => 'Official correspondence',
        'channels_email_desc' => 'For partnerships, commercial disputes and regulators.',
        'open_whatsapp' => 'Open WhatsApp',
        'call_now' => 'Call now',
        'send_email' => 'Send an email',

        // Header band
        'breadcrumb_home' => 'Home',
        'live_badge' => 'Our customer-care team is online now',
        'response_label' => 'Average resolution time',
        'response_value' => 'Under 15 minutes',

        // Form
        'fast_badge' => 'Reply in under 15 minutes',
        'name_ph' => 'Enter your full name',
        'name_hint' => 'Please use your registered name so tickets match at verification.',
        'phone_ph' => '50 000 0000',
        'email_ph' => 'name@example.com',
        'trust_strip' => 'Your data and transactions are protected and encrypted to the highest security standards.',

        // Channels
        'whatsapp_status' => 'Online now • instant reply',
        'phone_badge_free' => 'Free',
        'phone_availability' => 'Available around the clock (24/7)',
        'phone_networks' => 'All local networks',

        // Priority trust banner
        'banner_title' => 'Priority rapid response during live events',
        'banner_desc' => 'Support requests at the gates of live events are treated as top priority — we provide an instant replacement or a full refund with no delay.',
        'banner_cta' => 'See the full guarantee details',
    ],
];

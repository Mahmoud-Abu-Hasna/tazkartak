<?php

return [
    'title' => 'My account',
    'welcome' => 'Hi, :name',

    'tabs' => [
        'orders' => 'My Orders & Tickets',
        'listings' => 'My Listings',
        'profile' => 'My Profile',
        'rewards' => 'Rewards',
    ],

    'verify_banner' => [
        'message' => 'Your email is not verified yet. Verify it to unlock your full account.',
        'resend' => 'Resend verification link',
        'resent' => 'A new verification link has been sent to your email.',
    ],

    'orders' => [
        'heading' => 'My Orders & Tickets',
        'empty' => 'No orders yet. Browse events and make your first purchase.',
        'browse' => 'Browse events',
        'order_no' => 'Order #:id',
        'total' => 'Total',
        'download' => 'Download ticket',
        'confirm_attendance' => 'Confirm my attendance',
        'attendance_done' => 'Attendance confirmed. The seller is paid out within 48 business hours.',
        'attendance_too_early' => 'You can confirm attendance only after the event has started.',
        'awaiting_confirmation' => 'Awaiting payment confirmation',
        'awaiting_payout' =>'Awaiting payout to seller',
        'payout_released' => 'Paid out to seller',
    ],

    'listings' => [
        'heading' => 'My Listings',
        'empty' => "You haven't listed any tickets for sale yet.",
        'new' => 'List a ticket',
    ],

    'profile' => [
        'heading' => 'Personal information',
        'save' => 'Save changes',
        'saved' => 'Your profile has been saved.',
        'password_heading' => 'Change password',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'new_password_confirmation' => 'Confirm new password',
        'update_password' => 'Update password',
        'password_updated' => 'Your password has been updated.',
        'email_verified' => 'Verified',
        'email_unverified' => 'Not verified',
    ],

    'rewards' => [
        'heading' => 'Tazkartak Rewards',
        'points' => 'Points balance',
        'coming_soon' => 'The rewards programme is being prepared — stay tuned.',
    ],

    'status' => [
        // Order statuses
        'pending' => 'Awaiting payment',
        'paid' => 'Paid',
        'attended' => 'Attended',
        'released' => 'Released to seller',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
        'disputed' => 'Disputed',
        // Listing statuses
        'pending_review' => 'Under review',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'sold' => 'Sold',
        'withdrawn' => 'Withdrawn',
    ],
];

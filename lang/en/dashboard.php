<?php

return [
    'title' => 'My account',
    'welcome' => 'Hi, :name',

    'tabs' => [
        'orders' => 'My Orders & Tickets',
        'listings' => 'My Listings',
        'profile' => 'My Profile',
        'rewards' => 'Rewards',
        'earnings' => 'My Earnings',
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
        'report' => 'Report a problem',
        'report_heading' => 'Report a problem with this order',
        'report_help' => 'Tell us what went wrong (for example the ticket was rejected at the gate). Our team will review it; the seller payout is paused until then.',
        'report_reason_label' => 'What went wrong?',
        'report_submit' => 'Send report',
        'report_cancel' => 'Cancel',
        'report_success' => 'Your report was sent. Our team will review it and the seller payout is on hold meanwhile.',
        'report_already' => 'A report is already open for this order.',
        'report_closed' => 'The report on this order was already reviewed. If you have a new issue, please contact support.',
        'report_not_allowed' => 'You can only report a problem on a paid order.',
        'report_open' => 'Problem reported — under review',
        'cancel' => 'Cancel this order',
        'cancel_confirm' => 'Cancel this pending order? The seat hold is released right away. If you have already made a manual payment, our team will arrange your refund.',
        'cancel_yes' => 'Yes, cancel order',
        'cancel_keep' => 'Keep it',
        'cancel_success' => 'Your pending order was cancelled. Nothing was charged.',
        'cancel_not_allowed' => 'This order can no longer be cancelled here.',
    ],

    'listings' => [
        'heading' => 'My Listings',
        'empty' => "You haven't listed any tickets for sale yet.",
        'new' => 'List a ticket',
        'withdraw' => 'Withdraw listing',
        'withdraw_confirm' => 'Withdraw this listing? It will no longer be offered for sale.',
        'withdraw_yes' => 'Yes, withdraw',
        'withdraw_cancel' => 'Keep it',
        'withdraw_success' => 'Your listing has been withdrawn.',
        'withdraw_not_allowed' => 'This listing can no longer be withdrawn.',
        'withdraw_has_order' => 'This listing has an order in progress and cannot be withdrawn.',
    ],

    'earnings' => [
        'heading' => 'My earnings',
        'empty' => 'No sales yet. Your sold tickets and payouts will appear here.',
        'available_at' => 'Available on',
        'released_at' => 'Paid on',
        'total_held' => 'Pending payout',
        'total_released' => 'Paid out',
        'issue_open' => 'Buyer reported a problem — under review',
        'statuses' => [
            'held' => 'Held in escrow',
            'releasable' => 'Ready for release',
            'released' => 'Released',
            'voided' => 'Voided',
        ],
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

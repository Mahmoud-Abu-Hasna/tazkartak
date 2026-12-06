<?php

return [
    'title' => 'لوحة حسابي',
    'welcome' => 'مرحباً، :name',

    'tabs' => [
        'orders' => 'طلباتي وتذاكري',
        'listings' => 'إعلاناتي',
        'profile' => 'ملفي الشخصي',
        'rewards' => 'المكافآت',
    ],

    'verify_banner' => [
        'message' => 'بريدك الإلكتروني غير موثّق بعد. وثّقه لتفعيل كامل مزايا حسابك.',
        'resend' => 'إعادة إرسال رابط التوثيق',
        'resent' => 'تم إرسال رابط توثيق جديد إلى بريدك.',
    ],

    'orders' => [
        'heading' => 'طلباتي وتذاكري',
        'empty' => 'لا توجد طلبات بعد. تصفّح الفعاليات وابدأ أول عملية شراء.',
        'browse' => 'تصفّح الفعاليات',
        'order_no' => 'طلب رقم :id',
        'total' => 'الإجمالي',
        'download' => 'تحميل التذكرة',
        'confirm_attendance' => 'تأكيد حضوري للفعالية',
        'attendance_done' => 'تم تأكيد الحضور. سيُحوَّل المبلغ للبائع خلال 48 ساعة عمل.',
        'attendance_too_early' => 'لا يمكنك تأكيد الحضور إلا بعد بدء الفعالية.',
        'awaiting_confirmation' => 'بانتظار تأكيد الدفع',
        'awaiting_payout' =>'بانتظار تحويل المبلغ للبائع',
        'payout_released' => 'تم تحويل المبلغ للبائع',
    ],

    'listings' => [
        'heading' => 'إعلاناتي',
        'empty' => 'لم تنشئ أي إعلان بيع بعد.',
        'new' => 'أضف تذكرة للبيع',
    ],

    'profile' => [
        'heading' => 'المعلومات الشخصية',
        'save' => 'حفظ التغييرات',
        'saved' => 'تم حفظ ملفك الشخصي.',
        'password_heading' => 'تغيير كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'new_password' => 'كلمة المرور الجديدة',
        'new_password_confirmation' => 'تأكيد كلمة المرور الجديدة',
        'update_password' => 'تحديث كلمة المرور',
        'password_updated' => 'تم تحديث كلمة المرور.',
        'email_verified' => 'موثّق',
        'email_unverified' => 'غير موثّق',
    ],

    'rewards' => [
        'heading' => 'مكافآت تذكرتك',
        'points' => 'رصيد النقاط',
        'coming_soon' => 'برنامج المكافآت قيد التجهيز — ترقّب المزيد قريباً.',
    ],

    'status' => [
        // Order statuses
        'pending' => 'بانتظار الدفع',
        'paid' => 'مدفوع',
        'attended' => 'تم الحضور',
        'released' => 'تم التحويل للبائع',
        'cancelled' => 'ملغي',
        'refunded' => 'مُسترد',
        'disputed' => 'متنازع عليه',
        // Listing statuses
        'pending_review' => 'قيد المراجعة',
        'accepted' => 'مقبول',
        'rejected' => 'مرفوض',
        'sold' => 'مُباع',
        'withdrawn' => 'مسحوب',
    ],
];

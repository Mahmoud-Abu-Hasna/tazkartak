<?php

/*
 | Arabic validation messages. Only the rules the app actually uses are
 | translated here; any rule not listed falls back to the framework's
 | English copy via the fallback locale.
 */

return [
    'accepted' => 'يجب الموافقة على الشروط والأحكام للمتابعة.',
    'confirmed' => 'تأكيد :attribute غير متطابق.',
    'current_password' => 'كلمة المرور الحالية غير صحيحة.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صحيحاً.',
    'exists' => 'القيمة المحددة لـ :attribute غير صحيحة.',
    'lowercase' => 'يجب أن يكون :attribute بأحرف صغيرة.',
    'max' => [
        'string' => 'يجب ألا يزيد :attribute عن :max حرفاً.',
        'numeric' => 'يجب ألا يزيد :attribute عن :max.',
    ],
    'min' => [
        'string' => 'يجب ألا يقل :attribute عن :min أحرف.',
        'numeric' => 'يجب ألا يقل :attribute عن :min.',
    ],
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'same' => 'يجب أن يتطابق :attribute مع :other.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => ':attribute مُستخدم من قبل.',

    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن تحتوي :attribute على حرف كبير وحرف صغير.',
        'numbers' => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن تحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => 'ظهرت :attribute في تسريب بيانات. اختر كلمة مرور أخرى.',
    ],

    'attributes' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'login' => 'البريد الإلكتروني أو رقم الجوال',
        'phone' => 'رقم الجوال',
        'password' => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'new_password' => 'كلمة المرور الجديدة',
        'country_id' => 'الدولة',
        'city_id' => 'المدينة',
        'agree' => 'الموافقة على الشروط',
        'event_id' => 'الفعالية',
        'event_sector_id' => 'القطاع',
        'price' => 'السعر',
        'quantity' => 'عدد التذاكر',
        'seat_info' => 'تفاصيل المقعد',
        'pdfs' => 'ملفات التذاكر',
        'pdfs.*' => 'ملف التذكرة',
    ],
];

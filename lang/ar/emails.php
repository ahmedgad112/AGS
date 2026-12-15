<?php

/** Ready messages. {name} {email} {password} and {login_url} are filled when the email is sent. */
return [
    'sign_in' => 'تسجيل الدخول',
    'code' => [
        'subject' => 'كود استعادة كلمة المرور',
        'body' => "كود استعادة كلمة المرور بتاعك:\n\n:code\n\nالكود شغال لمدة :minutes دقايق. لو انت مطلبتوش، تجاهل الرسالة دي.",
    ],
    'own_password' => 'كلمة المرور اللي انت حاططها (لو نسيتها من هنا: :url)',
    'account' => [
        'name' => 'بيانات الحساب',
        'subject' => 'بيانات حسابك في :app',
        'body' => "أهلاً {name}،\n\nده حسابك على نظام :app:\n\nالإيميل: {email}\nكلمة المرور: {password}\nرابط الدخول: {login_url}\n\nياريت تغيّر كلمة المرور من الإعدادات بعد أول دخول.",
    ],
    'custom' => [
        'name' => 'رسالة من عندك',
        'subject' => 'رسالة من :app',
        'body' => "أهلاً {name}،\n\n",
    ],
    'invoice' => [
        'name' => 'فاتورة :code',
        'subject' => 'فاتورتك :code',
        'body' => "أهلاً {name}،\n\nدي تفاصيل فاتورتك :code عن مشروع :title:\n\nالمبلغ: :amount\nالمدفوع: :paid\nالباقي: :remaining\n\nتقدر تشوفها من هنا:\n:url",
    ],
    'quotation' => [
        'name' => 'عرض سعر :code',
        'subject' => 'عرض السعر :code',
        'body' => "أهلاً {name}،\n\nعرض السعر :code (:title) بإجمالي :amount جاهز.\n\nتقدر تشوفه من هنا:\n:url",
    ],
    'contract' => [
        'name' => 'عقد :code',
        'subject' => 'العقد :code',
        'body' => "أهلاً {name}،\n\nالعقد :code (:title) جاهز للمراجعة.\n\nتقدر تشوفه من هنا:\n:url",
    ],
];

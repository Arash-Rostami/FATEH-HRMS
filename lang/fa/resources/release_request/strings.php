<?php

return [
    'label'             => 'پشتیبانی',
    'plural_label'      => 'پشتیبانی',
    'nav_group'         => 'سیستم‌ها و ابزارها',
    'deleted_user'      => 'کاربر حذف‌شده',

    'fields' => [
        'user'              => 'ثبت‌کننده',
        'type'              => 'نوع درخواست',
        'title'             => 'عنوان',
        'body'              => 'متن درخواست',
        'status'            => 'وضعیت',
        'id'                => 'شناسه',
        'created_at'        => 'تاریخ ایجاد',
        'attachments'       => 'پیوست‌ها',
        'file'              => 'فایل',
        'view_file'         => 'مشاهدهٔ فایل',
        'response'          => 'پاسخ',
    ],

    'filters' => [
        'user' => 'ثبت‌کننده',
    ],

    'placeholders' => [
        'title'    => 'عنوان درخواست را وارد کنید',
        'body'     => 'درخواست خود را شرح دهید...',
        'response' => 'مثلاً: خارج از ضوابط',
    ],

    'hint' => [
        'user_locked'            => 'این درخواست با نام شما ثبت می‌شود.',
    ],

    'hints' => [
        'attachments' => 'می‌توانید تا :count فایل به درخواست پیوست کنید.',
        'response'    => 'ثبت‌کننده پاسخ شما را در «درخواست‌های من» می‌بیند.',
    ],

    'form' => [
        'section_meta'                 => 'اطلاعات درخواست',
        'section_meta_description'     => 'نوع، وضعیت و ثبت‌کنندهٔ درخواست',
        'section_content'              => 'محتوای درخواست',
        'section_content_description'  => 'عنوان و متن کامل درخواست را وارد کنید.',
    ],

    'action' => [
        'submit'            => 'ثبت درخواست',
        'submit_heading'     => 'ثبت درخواست پشتیبانی، پیشنهاد یا گزارش مشکل',
        'submit_description' => 'درخواست پشتیبانی، پیشنهاد یا گزارش مشکل را ثبت کنید.',
        'create'             => 'ایجاد درخواست',
        'reject'             => 'رد کردن',
        'reject_heading'     => 'رد کردن درخواست',
        'resolve'            => 'حل شد',
        'resolve_heading'    => 'ثبت درخواست به‌عنوان حل‌شده',
    ],

    'notifications' => [
        'submitted' => 'درخواست شما با موفقیت ثبت شد.',
        'rejected'  => 'درخواست رد شد.',
        'resolved'  => 'درخواست به‌عنوان حل‌شده ثبت شد.',
    ],

    'validation' => [
        'attachments' => [
            'max_size'   => 'حجم فایل باید حداکثر :mb مگابایت باشد. فایل کوچک‌تری انتخاب کنید.',
            'mime_types' => 'این نوع فایل پذیرفته نمی‌شود. تصویر، PDF، Word، Excel یا Markdown (md) پیوست کنید.',
            'max_items'  => 'می‌توانید حداکثر :count فایل پیوست کنید.',
        ],
    ],

    'export' => [
        'completed' => ':count مورد با موفقیت خروجی گرفته شد.',
    ],
];

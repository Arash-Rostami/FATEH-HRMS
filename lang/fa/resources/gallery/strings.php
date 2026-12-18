<?php

return [
    'label' => 'گالری تصویر و ویدیو',
    'plural_label' => 'گالری تصویر و ویدیو',
    'nav_group'         => 'محتوا و ارتباطات',

    'fields' => [
        'title' => 'عنوان',
        'description' => 'توضیحات',
        'department' => 'واحد سازمانی',
        'department_hint' => 'برای نمایش به یک واحد، آن را اینجا انتخاب کنید. برای چند واحد از کادر بعدی استفاده کنید. اگر هر دو خالی باشند، همه گالری را می‌بینند.',
        'departments_multi' => 'واحدهای سازمانی (چندگانه)',
        'departments_multi_hint' => 'واحدهایی را انتخاب کنید که باید گالری را ببینند. با انتخاب واحدها در این کادر، انتخاب کادر قبلی پاک می‌شود. اگر هر دو خالی باشند، گالری برای همه نمایش داده می‌شود.',
        'public_gallery' => 'عمومی',
        'department_unresolved' => 'واحد نامشخص',
        'event_date' => 'تاریخ رویداد',
        'photos' => 'محتوا',
        'preview' => 'پیش‌نمایش',
        'count' => 'تعداد موارد',
        'video_badge' => 'ویدیو',
        'duration' => 'مدت',
        'type_image' => 'تصویر',
        'type_video' => 'ویدیو',
        'type_mixed' => 'ترکیبی',
        'created_at' => 'تاریخ ایجاد',
        'updated_at' => 'آخرین به‌روزرسانی',
    ],

    'form' => [
        'section_info'   => 'اطلاعات گالری',
        'section_access' => 'دسترسی و اشتراک',
        'section_photos' => 'محتوای گالری',
    ],

    'filters' => [
        'visibility' => 'دسترسی',
        'private' => 'خصوصی (مخصوص واحد)',
        'public' => 'عمومی',
        'shared_type' => 'نوع اشتراک‌گذاری',
        'single_department' => 'تک‌واحدی',
        'multiple_departments' => 'چندواحدی (مشترک)',
        'event_date_range' => 'بازهٔ تاریخ رویداد',
        'date_from' => 'از تاریخ',
        'date_until' => 'تا تاریخ',
    ],

    'hints' => [
        'title' => 'عنوان گالری که در فهرست و جستجو نمایش داده می‌شود.',
        'description' => 'توضیح کوتاهی دربارهٔ محتوا یا مناسبت این گالری (اختیاری).',
        'path' => 'هر گالری تا :files فایل می‌پذیرد. هر تصویر JPG، PNG، GIF یا WebP تا :img مگابایت و هر ویدیوی MP4، WebM یا MOV تا :vid مگابایت.',
    ],

    'export' => [
        'completed' => ':count مورد با موفقیت صادر شد.',
    ],
];

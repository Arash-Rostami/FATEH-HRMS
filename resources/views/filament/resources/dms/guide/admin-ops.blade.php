@php
    $rows = [
        [
            'icon' => 'description',
            'label' => 'فرم ویرایش — دو بخش',
            'hint' => 'بخش «مشخصات سند»: نوع، عنوان، کد، نسخه، وضعیت، فایل اصلی، فایل‌های الحاقی و توضیحات بازبینی. بخش «مالکیت و دسترسی»: واحدهای مالک، کاربران اختصاصی، پیش‌نمایش، برچسب‌ها و اطلاعات تکمیلی که هر کدام یک عنوان و یک مقدار دارند.',
        ],
        [
            'icon' => 'file_present',
            'label' => 'نام‌گذاری خودکار فایل',
            'hint' => 'هنگام بارگذاری، نام فایل خودکار عوض می‌شود و نام اصلی آن روی سرور ذخیره نمی‌شود. کاربر فایل را با نامی دانلود می‌کند که از نام سازمان، کد سند، نسخه و نوع فایل ساخته شده است. اگر چند فایل از یک نوع باشند (مثلاً دو Excel)، شماره می‌گیرند. فایل‌هایی که قبلاً بارگذاری شده‌اند تغییر نمی‌کنند.',
        ],
        [
            'icon' => 'rule',
            'label' => 'یکتایی کد و نسخه فقط برای اسناد فعال',
            'hint' => 'دو سند «فعال» نمی‌توانند کد و نسخهٔ یکسان داشته باشند. سندهای «منسوخ شده» یا «در حال بررسی» می‌توانند کد و نسخهٔ تکراری داشته باشند. این بررسی هنگام ذخیرهٔ فرم انجام می‌شود.',
        ],
        [
            'icon' => 'visibility',
            'label' => 'بخش «آمار مطالعه»',
            'hint' => 'در صفحهٔ ویرایش، بخش «آمار مطالعه» وضعیت، تعداد و آخرین زمان مطالعهٔ هر کاربر را نشان می‌دهد. در جزئیات سند نیز تعداد کل و فهرست مطالعه‌کنندگان را می‌بینید.',
        ],
        [
            'icon' => 'account_tree',
            'label' => 'گروه‌بندی خودکار از عنوان‌های اطلاعات تکمیلی و برچسب‌ها',
            'hint' => 'فهرست گروه‌ها خودکار از عنوان‌های برچسب‌ها و اطلاعات تکمیلی ساخته می‌شود. عنوان‌هایی که فقط در فاصله یا بزرگی حروف فرق دارند، یک گروه می‌شوند. با ذخیرهٔ سند، این فهرست به‌روز می‌شود.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'با عملیات گروهی «خروجی Excel» می‌توانید اسناد انتخاب‌شده را صادر کنید — شامل کد، نسخه، نوع، وضعیت، واحدهای مالک (به‌صورت متن)، شمارش کاربران اختصاصی، مجموع مطالعه، توضیحات بازبینی، برچسب‌ها و تاریخ ایجاد (شمسی).',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">عملیات مدیریتی شما روی اسناد</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        شما اسناد را می‌سازید، ویرایش می‌کنید، فایل‌ها را جایگزینی می‌کنید، آمار مطالعه را بازبینی می‌کنید و خروجی اکسل می‌گیرید. با تغییر فایل اصلی یا توضیحات بازبینی، تأیید همهٔ کاربران پاک می‌شود تا نسخهٔ تازه را دوباره بخوانند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">عملیات روی هر سند و فرم</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($rows as $r)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $r['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $r['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $r['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر فایل اصلی را عوض کنید، همهٔ تأییدها پاک می‌شوند و سند دوباره برای کاربران در «اقدام مورد نیاز» می‌آید، حتی اگر وضعیت سند «در حال بررسی» باشد. حتی برای یک اصلاح کوچک هم همین اتفاق می‌افتد.
            </p>
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2 mt-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                آمار مطالعه بخش جداگانه ندارد؛ هر کس بتواند سند را باز کند آن را می‌بیند و در صفحهٔ ویرایش می‌تواند مدیریتش کند.
            </p>
        </div>
    </div>
</div>
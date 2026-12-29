@php
    $mbImage = convertToPersian((string) intdiv((int) config('uploads.image'), 1024));
    $mbDoc = convertToPersian((string) intdiv((int) config('uploads.document'), 1024));
    $ops = [
        [
            'icon' => 'visibility',
            'label' => 'مشاهده',
            'hint' => 'تصویر، توضیحات، واحد، مخاطبان، نویسنده، وضعیت و تاریخ‌های گزارش را می‌بینید.',
        ],
        [
            'icon' => 'edit',
            'label' => 'ویرایش',
            'hint' => 'فرم دو زبانه دارد: «اطلاعات اصلی» (عنوان، مخاطبان، تاریخ‌ها و توضیحات) و «فایل‌ها» (تصویر جلد و فایل گزارش).',
        ],
        [
            'icon' => 'delete',
            'label' => 'حذف',
            'hint' => 'با حذف گزارش، فایل‌های آن هم پاک می‌شوند. برای پنهان‌کردن موقت گزارش از کاربران، به‌جای حذف، وضعیت آن را غیرفعال کنید.',
        ],
        [
            'icon' => 'auto_awesome',
            'label' => 'جابه‌جایی بین بخش‌ها',
            'hint' => 'دکمه‌های بالای فهرست شما را به بخش‌های مرتبطی می‌برند که به آن‌ها دسترسی دارید.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'گزارش‌ها را انتخاب کنید و از «عملیات گروهی» خروجی اکسل بگیرید. خروجی همهٔ مشخصات گزارش را دارد، از جمله مخاطبان، سنجاق و تاریخ انقضا.',
        ],
        [
            'icon' => 'visibility_off',
            'label' => 'فعال‌سازی/غیرفعال‌سازی گروهی',
            'hint' => 'اگر مجوز ویرایش دارید، چند گزارش را انتخاب و از عملیات گروهی فعال یا غیرفعال کنید. برای تغییر یک گزارش، از کلید «وضعیت» همان ردیف استفاده کنید.',
        ],
    ];
    $form = [
        [
            'icon' => 'label',
            'label' => 'عنوان + نویسنده + واحد',
            'hint' => 'عنوان الزامی است. نویسنده را از فهرست کاربران جستجو و انتخاب کنید. انتخاب واحد اختیاری است و فقط موضوع گزارش را نشان می‌دهد؛ مخاطبان را در «دسترسی واحدها» تعیین کنید.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت انتشار',
            'hint' => 'گزارش تازه به‌طور پیش‌فرض فعال است. برای برداشتن آن از فهرست کاربران، وضعیت را غیرفعال کنید.',
        ],
        [
            'icon' => 'image',
            'label' => 'تصویر جلد',
            'hint' => 'فقط تصویر، حداکثر ' . $mbImage . ' مگابایت؛ می‌توانید آن را ویرایش، باز یا دانلود کنید.',
        ],
        [
            'icon' => 'file_present',
            'label' => 'فایل گزارش',
            'hint' => 'نسخهٔ نهایی را با قالب PDF، Word، Excel یا PowerPoint و حداکثر اندازهٔ ' . $mbDoc . ' مگابایت بارگذاری کنید. کاربر همین فایل را دریافت می‌کند.',
        ],
        [
            'icon' => 'subject',
            'label' => 'توضیحات',
            'hint' => 'متن را با رنگ، عنوان، جدول و پیوند بنویسید. کدهای ناامن هنگام ذخیره پاک می‌شوند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کار شما: ساخت گزارش، بارگذاری فایل و انتشار</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف سه دکمه دارد: مشاهده، ویرایش و حذف. گزارش تازه را از بالای صفحه بسازید. با جست‌وجوی سراسری هم می‌توانید مستقیم به صفحهٔ ویرایش یک گزارش بروید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">عملیات روی هر ردیف</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($ops as $op)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $op['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $op['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $op['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">edit</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فرم ویرایش — دو زبانه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($form as $f)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $f['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $f['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                گزارش غیرفعال در پنل کاربر دانلود نمی‌شود، ولی هر کس نشانی مستقیم فایل را داشته باشد می‌تواند آن را باز کند.
            </p>
        </div>
    </div>

    <div class="flex items-start gap-4 rounded-2xl bg-[var(--md-sys-color-tertiary-container)] p-5">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-on-tertiary-container)] mt-0.5">tips_and_updates</span>
        <p class="text-[12px] leading-relaxed font-bold text-[var(--md-sys-color-on-tertiary-container)]">
            اگر می‌خواهید کاربران گزارش نیمه‌کاره را نبینند، اول آن را غیرفعال کنید و بعد از پایان کار دوباره فعال کنید.
        </p>
    </div>
</div>

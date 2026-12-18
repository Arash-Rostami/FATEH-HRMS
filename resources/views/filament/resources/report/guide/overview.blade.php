@php
    $mbImage = convertToPersian((string) intdiv((int) config('uploads.image'), 1024));
    $mbDoc = convertToPersian((string) intdiv((int) config('uploads.document'), 1024));
    $fields = [
        [
            'icon' => 'label',
            'label' => 'عنوان',
            'tag' => 'الزامی',
            'hint' => 'عنوان گزارش که در فهرست، جستجوی سراسری پنل و کارتِ کاربر نمایش داده می‌شود. حداکثر ۲۵۵ کاراکتر.',
        ],
        [
            'icon' => 'subject',
            'label' => 'توضیحات',
            'tag' => 'متنی غنی',
            'hint' => 'متن گزارش با ویرایشگر متن: رنگ، عنوان، جدول و لینک. هنگام ذخیره، محتوای خطرناک پاک می‌شود. در کارت گزارش برای کاربر با همین قالب‌بندی دیده می‌شود.',
        ],
        [
            'icon' => 'badge',
            'label' => 'واحد سازمانی',
            'tag' => 'اختیاری',
            'hint' => 'واحدی که گزارش دربارهٔ آن است. کاربران می‌توانند گزارش‌ها را بر اساس این واحد فیلتر کنند. این گزینه دسترسی را تعیین نمی‌کند؛ برای انتخاب مخاطبان از «دسترسی واحدها» استفاده کنید.',
        ],
        [
            'icon' => 'person',
            'label' => 'نویسنده',
            'tag' => 'الزامی',
            'hint' => 'نویسنده یا مسئول ارائهٔ گزارش. در فهرست، صفحهٔ جزئیات و خروجی اکسل به‌صورت نام کاربر نمایش داده می‌شود.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت',
            'tag' => 'انتشار',
            'hint' => 'با فعال‌کردن گزارش، مخاطبانش می‌توانند آن را در «کتابخانه (گزارشات)» ببینند و دانلود کنند. با غیرفعال‌کردن، گزارش از دسترس آن‌ها خارج می‌شود و در پنل مدیریت می‌ماند.',
        ],
        [
            'icon' => 'share',
            'label' => 'دسترسی واحدها',
            'tag' => 'مخاطبان',
            'hint' => 'در «دسترسی واحدها»، مخاطبان را مشخص کنید. اگر هیچ واحدی انتخاب نکنید، گزارش برای همه قابل مشاهده است.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'سنجاق',
            'tag' => 'نمایش',
            'hint' => 'برای نمایش گزارش بالای فهرست کاربران، آن را سنجاق کنید.',
        ],
        [
            'icon' => 'calendar_month',
            'label' => 'تاریخ گزارش',
            'tag' => 'اختیاری',
            'hint' => 'تاریخ یا دورهٔ شمسی که گزارش به آن تعلق دارد؛ مستقل از تاریخ بارگذاری. در جدول قابل مرتب‌سازی است و فیلتر بازه‌ای دارد.',
        ],
        [
            'icon' => 'event_busy',
            'label' => 'تاریخ انقضا',
            'tag' => 'اختیاری',
            'hint' => 'بعد از تاریخ انقضا، گزارش از فهرست کاربران پنهان می‌شود. برای دسترسی بدون مهلت، تاریخ را خالی بگذارید.',
        ],
        [
            'icon' => 'image',
            'label' => 'تصویر جلد',
            'tag' => 'اختیاری',
            'hint' => 'حداکثر ' . $mbImage . ' مگابایت. اگر خالی باشد، یک تصویر پیش‌فرض متناسب با فرمت فایل نمایش داده می‌شود.',
        ],
        [
            'icon' => 'file_present',
            'label' => 'فایل گزارش',
            'tag' => 'الزامی',
            'hint' => 'فایل اصلی گزارش؛ PDF، Word، Excel یا PowerPoint، حداکثر ' . $mbDoc . ' مگابایت. کاربر همین فایل را دانلود می‌کند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">description</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">«گزارش» یک سندِ منتشرشده برای همکاران است</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        فایل PDF، Word، Excel یا PowerPoint را بارگذاری کنید و عنوان، توضیح و مخاطبان آن را مشخص کنید. کاربرانِ دارای دسترسی می‌توانند گزارش فعال را در «کتابخانه (گزارشات)» ببینند و دریافت کنند.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        «کتابخانه (گزارشات)» و «رسانه» در منوی مدیریت جدا هستند. اگر به هر دو دسترسی دارید، با دکمه‌های بالای فهرست بین آن‌ها جابه‌جا شوید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلدهای هر گزارش</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($fields as $f)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $f['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-[var(--md-sys-color-surface-container-high)] text-[var(--md-sys-color-on-surface)]">
                                {{ $f['tag'] }}
                            </span>
                        </div>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $f['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                «نوع فایل» را خودکار از پسوند فایل گزارش تشخیص می‌دهد و قابل ویرایش نیست. «پیش‌نمایش» هم خودکار است: اگر تصویر جلد باشد همان نمایش داده می‌شود، وگرنه یک تصویر پیش‌فرض متناسب با نوع فایل.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">linked_services</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">اتصال به سایر ماژول‌ها</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">groups</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">واحدهای سازمانی</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">زیرِ صفحهٔ ویرایش هر واحد، بخش «گزارش‌ها» گزارش‌های منتشرشدهٔ آن واحد را فهرست می‌کند. از آنجا می‌توانید مستقیم گزارش بسازید یا ویرایش کنید — بدون رفتن به صفحهٔ گزارش‌ها.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">person</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">کاربران</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">زیرِ صفحهٔ ویرایش هر کاربر، بخش «گزارش‌ها» گزارش‌های منتشرشدهٔ آن نویسنده را نشان می‌دهد.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">visibility</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">پنل کاربر (بخش گزارش‌ها در دانش سازمانی)</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">کاربران گزارش‌های فعال و در دسترسشان را به‌صورت کارت یا فهرست می‌بینند. می‌توانند گزارش‌ها را بر اساس واحد فیلتر و فایلشان را دانلود کنند. برای جزئیات، زبانهٔ «تجربهٔ کاربر» را باز کنید.</p>
                </div>
            </div>
        </div>
    </div>
</div>

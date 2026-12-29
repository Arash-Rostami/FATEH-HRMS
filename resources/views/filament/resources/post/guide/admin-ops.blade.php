@php
    $ops = [
        [
            'icon' => 'visibility',
            'label' => 'مشاهده',
            'hint' => 'همهٔ اطلاعات اعلان را نشان می‌دهد: عنوان، متن، تصویر، نویسنده، سنجاق، فعال بودن، مخاطبان و تاریخ‌ها به شمسی. نشان سنجاقِ روشن نارنجی و خاموش خاکستری است.',
        ],
        [
            'icon' => 'edit',
            'label' => 'ویرایش',
            'hint' => 'فرم اعلان را باز می‌کند: عنوان و متن در یک ستون؛ نویسنده، سنجاق، فعال بودن، مخاطبان و تصویر در ستون دیگر.',
        ],
        [
            'icon' => 'delete',
            'label' => 'حذف',
            'hint' => 'اعلان و تصویرش را برای همیشه پاک می‌کند. اگر سنجاق‌شده بود، جدیدترین سنجاق بعدی جای آن را می‌گیرد. نقطهٔ منوی کاربران هم خودکار به‌روز می‌شود.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'اعلان‌ها را انتخاب کنید و از «عملیات گروهی» خروجی بگیرید. ستون‌ها: شناسه، عنوان، متن ساده، نویسنده، سنجاق، فعال بودن، مخاطبان و تاریخ انتشار.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت و مخاطبان',
            'hint' => 'اعلان غیرفعال فقط در پنل مدیریت دیده می‌شود. اگر بخشی را انتخاب نکنید اعلان عمومی است؛ با انتخاب واحد، اعلان و خبر آن فقط به همان واحدها می‌رسد.',
        ],
        [
            'icon' => 'visibility_off',
            'label' => 'فعال‌سازی/غیرفعال‌سازی گروهی',
            'hint' => 'چند اعلان را انتخاب کنید و از «عملیات گروهی» همه را یک‌جا فعال یا غیرفعال کنید. این گزینه فقط برای کسی است که اجازهٔ ویرایش دارد.',
        ],
    ];
    $tabs = [
        ['label' => 'همه', 'hint' => 'تمام اعلانات — بدون فیلتر اضافه. زبانهٔ پیش‌فرض.'],
        ['label' => 'سنجاق‌شده', 'hint' => 'فقط اعلانات سنجاق‌شده؛ تعداد به‌صورت نشان زرد روی زبانه می‌نشیند.'],
        ['label' => 'عادی', 'hint' => 'اعلانات غیرسنجاق؛ تعداد به‌صورت نشان خاکستری روی زبانه می‌نشیند.'],
        ['label' => 'فعال / غیرفعال', 'hint' => 'دو زبانهٔ جدا با نشان سبز و قرمز؛ غیرفعال‌ها فقط در پنل کاربر پنهان‌اند.'],
    ];
    $filters = [
        ['label' => 'سنجاق‌شده', 'hint' => 'فیلتر دوحالته: فقط اعلانات سنجاق‌شده را نشان می‌دهد.'],
        ['label' => 'دارای تصویر', 'hint' => 'فقط اعلانات دارای تصویر را نشان می‌دهد.'],
        ['label' => 'بازه تاریخ انتشار', 'hint' => 'اعلان‌های منتشرشده بین دو تاریخ را نشان می‌دهد.'],
        ['label' => 'فعال بودن و مخاطبان', 'hint' => 'اعلان‌ها را بر اساس فعال یا غیرفعال بودن، عمومی یا محدود بودن و واحد مخاطب جدا می‌کند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کار شما در این صفحه: ساخت اعلان، سنجاق و نظارت بر انتشار</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف جدول یک اعلان است و دکمه‌های مشاهده، ویرایش و حذف دارد. با کلیدهای «سنجاق» و «فعال» می‌توانید همان‌جا در جدول وضعیت را عوض کنید. جستجوی سراسری پنل هم اعلان را با عنوان، متن یا نام نویسنده پیدا می‌کند.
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
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">tab</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">زبانه‌های فهرست</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($tabs as $t)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">tab</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $t['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $t['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر زبانه‌ها را نمی‌بینید، آن‌ها را در تنظیمات نمایش خودتان روشن کنید.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">filter_alt</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلترها</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($filters as $f)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">filter_list</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $f['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                ترتیب پیش‌فرض جدول: سنجاق‌ها بالاتر، سپس جدیدترین.
            </p>
        </div>
    </div>
</div>
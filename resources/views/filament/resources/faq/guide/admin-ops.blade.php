@php
    $ops = [
        [
            'icon' => 'visibility',
            'label' => 'مشاهده',
            'hint' => 'پرسش، پاسخ و اطلاعات ثبت آن (دسته‌بندی، ثبت‌کننده، واحد و تاریخ‌ها) را بدون امکان تغییر نشان می‌دهد.',
        ],
        [
            'icon' => 'edit',
            'label' => 'ویرایش',
            'hint' => 'فرم پرسش را باز می‌کند. همه‌چیز جز «ثبت‌کننده» قابل تغییر است. بعد از ذخیره، کاربران برچسب «به‌روزرسانی» را روی پرسش می‌بینند.',
        ],
        [
            'icon' => 'delete',
            'label' => 'حذف',
            'hint' => 'پرسش برای همیشه پاک می‌شود و کاربران دیگر آن را نمی‌بینند. چند پرسش را هم می‌توانید یک‌جا حذف کنید.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'چند پرسش را انتخاب کنید و خروجی بگیرید. فایل شامل شناسه، دسته‌بندی، پرسش، پاسخ، ثبت‌کننده، واحد و تاریخ ثبت (شمسی) است.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کار شما در این صفحه: نوشتن، دسته‌بندی و به‌روز نگه داشتن پرسش‌ها</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف جدول یک پرسش است و سه دکمهٔ مشاهده، ویرایش و حذف دارد. برای پرسش تازه، دکمهٔ «افزودن مورد» بالای صفحه را بزنید. جست‌وجوی بالای پنل، پرسش را با دسته‌بندی یا نام و توضیح واحد پیدا می‌کند، نه با متن آن. برای جست‌وجو در متن، از کادر جست‌وجوی خود جدول استفاده کنید.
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
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                همهٔ پرسش‌ها، چه عمومی و چه مربوط به یک واحد، برای همهٔ کاربران دیده می‌شوند. مطلب محرمانه ننویسید.
            </p>
        </div>
    </div>
</div>
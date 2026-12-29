@php
    $areas = [
        [
            'icon' => 'slideshow',
            'label' => 'نمای کارتی و نوار تاریخ',
            'hint' => 'در رایانه، کاربر می‌تواند گزارش‌ها را به شکل کارت‌های کنار هم ببیند و تاریخ کنار کارت‌ها را نشان دهد یا پنهان کند.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'نشان شخصی',
            'hint' => 'کاربر گزارش دلخواهش را نشان می‌کند و با «فقط نشان‌شده‌ها» سراغش می‌رود. نشان‌ها فقط در مرورگر خود او می‌مانند.',
        ],
        [
            'icon' => 'view_list',
            'label' => 'نمای فهرستی و موبایل',
            'hint' => 'صفحه با نمای فهرستی باز می‌شود و در گوشی همیشه فهرستی است. انتخاب نمای کاربر تا وقتی وارد سامانه است می‌ماند.',
        ],
        [
            'icon' => 'category',
            'label' => 'جست‌وجو و فیلتر واحد',
            'hint' => 'کاربر از دکمهٔ شناور «جستجو و فیلتر» در عنوان و توضیحات جست‌وجو می‌کند و گزارش‌های یک واحد را جدا می‌کند. هر دو با هم هم کار می‌کنند.',
        ],
        [
            'icon' => 'history',
            'label' => 'گزارش‌های اخیر',
            'hint' => 'در نمای فهرستی، ۶ گزارشی که کاربر آخر باز کرده بالای صفحه می‌ماند.',
        ],
        [
            'icon' => 'expand_more',
            'label' => 'نمایش بیشتر',
            'hint' => 'با دکمهٔ «نمایش بیشتر» هر بار ۱۰ گزارش دیگر می‌آید، تا سقف ۱۰۰ گزارش.',
        ],
        [
            'icon' => 'open_in_full',
            'label' => 'مشاهدهٔ جزئیات',
            'hint' => 'با زدن هر گزارش، پنجره‌ای با تصویر، تاریخ، متن کامل و دکمهٔ دانلود باز می‌شود. تصویر را هم می‌توان بزرگ کرد.',
        ],
        [
            'icon' => 'download',
            'label' => 'دانلود فایل',
            'hint' => 'کاربر فایل اصلی (PDF، Word، Excel یا PowerPoint) را دانلود می‌کند، فقط برای گزارش‌هایی که اجازهٔ دیدنشان را دارد.',
        ],
        [
            'icon' => 'visibility_off',
            'label' => 'گزارش مخفی',
            'hint' => 'گزارش غیرفعال، منقضی یا مخصوص واحدهای دیگر دیده نمی‌شود؛ حتی با پیوند مستقیم، که فقط فهرست گزارش‌ها را باز می‌کند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در بخش «کتابخانه (گزارشات)» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر کاربر فقط گزارش‌هایی را می‌بیند که اجازه‌شان را دارد. اگر کسی گزارشی را پیدا نمی‌کند، وضعیت، تاریخ انقضا و مخاطبان آن را بررسی کنید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">show_chart</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">رفتارهای کلیدی از دید کاربر</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($areas as $a)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $a['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $a['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $a['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر تصویر جلد انتخاب نشده باشد، تصویری متناسب با نوع فایل نمایش داده می‌شود. نشان «به‌روز شده» یعنی گزارش بعد از ثبت تغییر کرده است.
            </p>
        </div>
    </div>

    <div class="flex items-start gap-4 rounded-2xl bg-[var(--md-sys-color-tertiary-container)] p-5">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-on-tertiary-container)] mt-0.5">help</span>
        <p class="text-[12px] leading-relaxed font-bold text-[var(--md-sys-color-on-tertiary-container)]">
            کاربر همین نکته‌ها را از «راهنمای گزارش‌ها» در بالای صفحه می‌خواند.
        </p>
    </div>
</div>

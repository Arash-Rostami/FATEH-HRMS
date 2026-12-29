@php
    $panels = [
        [
            'icon' => 'search',
            'label' => 'جستجو و فیلتر',
            'hint' => 'کاربر در متن پرسش و پاسخ جست‌وجو می‌کند و می‌تواند یک دسته یا واحد را انتخاب کند. «حذف فیلترها» همه را پاک می‌کند.',
        ],
        [
            'icon' => 'expand_more',
            'label' => 'باز کردن پاسخ',
            'hint' => 'با زدن روی پرسش، پاسخ باز یا بسته می‌شود. لینک‌های داخل پاسخ در زبانهٔ جدید باز می‌شوند.',
        ],
        [
            'icon' => 'center_focus_strong',
            'label' => 'آمدن از جست‌وجوی سراسری',
            'hint' => 'کاربر فقط همان پرسش را با پاسخ باز می‌بیند. بستن «نتیجهٔ جستجو»، یا جست‌وجو و فیلتر تازه، فهرست را برمی‌گرداند.',
        ],
        [
            'icon' => 'grid_view',
            'label' => 'نمای کارتی و فهرستی',
            'hint' => 'در رایانه کاربر بین کارت و فهرست انتخاب می‌کند (اگر نمای کارتی برای سازمان روشن باشد). در گوشی همیشه فهرست می‌بیند.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'نشان و کپی',
            'hint' => 'کاربر می‌تواند پرسش را نشان کند و با «فقط نشان‌شده‌ها» دوباره پیدایش کند. نشان‌ها فقط در همان مرورگر می‌مانند. دکمهٔ کپی، متن پرسش و پاسخ را کپی می‌کند.',
        ],
        [
            'icon' => 'edit_calendar',
            'label' => 'برچسب «ثبت» و «به‌روزرسانی»',
            'hint' => 'پرسشی که تغییر نکرده، برچسب «ثبت» با تاریخ ساخت دارد. پرسش ویرایش‌شده برچسب رنگیِ «به‌روزرسانی» با تاریخ آخرین تغییر می‌گیرد.',
        ],
        [
            'icon' => 'view_list',
            'label' => 'نمایش بیشتر',
            'hint' => 'فهرست با ' . convertToPersian('10') . ' پرسش شروع می‌شود و دکمهٔ «نمایش بیشتر» هر بار ' . convertToPersian('10') . ' پرسش دیگر نشان می‌دهد.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ «پرسش‌های متداول» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        کاربر همهٔ پرسش‌ها را می‌بیند و با زدن روی هر کدام، پاسخش را باز می‌کند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">widgets</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">قابلیت‌های پنل کاربر</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($panels as $p)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $p['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $p['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $p['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                کاربران نمی‌توانند پرسش بسازند یا ویرایش کنند. اگر کسی از پاسخ اشتباهی خبر داد، همین‌جا اصلاحش کنید.
            </p>
        </div>
    </div>
</div>

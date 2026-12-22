@php
    $panels = [
        [
            'icon' => 'search',
            'label' => 'جستجو و فیلتر',
            'hint' => 'جست‌وجو هم متن پرسش و هم متن پاسخ را بررسی می‌کند. برای محدود کردن نتیجه‌ها، دکمهٔ یکی از دسته‌بندی‌ها یا واحدها را بزنید؛ دکمهٔ «همه» آن فیلتر را لغو می‌کند.',
        ],
        [
            'icon' => 'expand_more',
            'label' => 'باز کردن پاسخ',
            'hint' => 'برای دیدن پاسخ، روی پرسش بزنید. با زدن دوباره، پاسخ بسته می‌شود. پیوندهای پاسخ در زبانهٔ جدید مرورگر باز می‌شوند.',
        ],
        [
            'icon' => 'center_focus_strong',
            'label' => 'حالت تمرکز',
            'hint' => 'وقتی کاربر پرسشی را از جست‌وجوی سراسری باز کند، فقط همان یک پرسش با پاسخ آن دیده می‌شود. با دکمهٔ بستن کنار «نتیجهٔ جستجو»، یا با جست‌وجوی تازه یا تغییر فیلتر دسته‌بندی یا واحد، فهرست دوباره نمایش داده می‌شود.',
        ],
        [
            'icon' => 'grid_view',
            'label' => 'نمای کارتی و فهرستی',
            'hint' => 'در رایانه، کاربر می‌تواند پرسش‌ها را به‌صورت کارت یا فهرست ببیند. در گوشی همیشه فهرست نمایش داده می‌شود.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'نشان و کپی',
            'hint' => 'کاربر با «نشان کردن» پرسش را برای مراجعهٔ بعدی نگه می‌دارد. فیلتر «فقط نشان‌شده‌ها» پرسش‌های نشان‌شده را در همان مرورگر نمایش می‌دهد. دکمهٔ کپی، متن پرسش و پاسخ را کپی می‌کند.',
        ],
        [
            'icon' => 'edit_calendar',
            'label' => 'برچسب «ثبت» و «به‌روزرسانی»',
            'hint' => 'هر کارت یک برچسب تاریخ دارد: اگر پرسش هیچ‌وقت ویرایش نشده باشد، برچسب «ثبت» با تاریخ ایجاد و آیکون calendar_today نمایش داده می‌شود؛ اگر حداقل یک‌بار ویرایش شده باشد (تاریخ ویرایش از تاریخ ایجاد جدیدتر باشد)، برچسب «به‌روزرسانی» با آیکون ویرایش تقویم و رنگ ثانویه ظاهر می‌شود.',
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
        کاربر در زبانهٔ «پرسش‌های متداول» همهٔ پرسش‌ها را می‌بیند و با زدن روی هر پرسش، پاسخ آن را باز می‌کند. برای کوتاه کردن فهرست، می‌تواند دسته‌بندی یا واحد را انتخاب کند.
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
                برخلاف بسیاری از ماژول‌ها، کاربر نمی‌تواند پرسشی بسازد یا ویرایش کند — نگهداریِ محتوا فقط در این صفحهٔ مدیریت انجام می‌شود. اگر کاربر گزارش یک پرسشِ اشتباه می‌دهد، باید اینجا اصلاح شود.
            </p>
        </div>
    </div>
</div>

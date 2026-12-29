@php
    $panels = [
        [
            'icon' => 'dataset_linked',
            'label' => 'بخش داخلی',
            'hint' => 'لینک‌های «داخلی». اگر لینک آدرس داخلی داشته باشد و کاربر در شبکهٔ سازمان باشد، در همان زبانه باز می‌شود؛ در غیر این صورت آدرس خارجی در زبانهٔ جدید باز می‌شود. اگر لینکی نباشد، پیام «هیچ سامانه داخلی تعریف نشده» دیده می‌شود.',
        ],
        [
            'icon' => 'public',
            'label' => 'بخش خارجی',
            'hint' => 'لینک‌های «خارجی» که همیشه در زبانهٔ جدید باز می‌شوند. اگر لینکی نباشد، پیام «هیچ سامانه خارجی تعریف نشده» دیده می‌شود.',
        ],
        [
            'icon' => 'history',
            'label' => 'اخیراً باز شده',
            'hint' => convertToPersian('6') . ' لینک آخری که کاربر باز کرده، بالای صفحه می‌ماند. فقط در همان مرورگر ذخیره می‌شود و «پاک کردن» خالی‌اش می‌کند.',
        ],
    ];
    $nuggets = [
        [
            'icon' => 'swap_horiz',
            'chip' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'label' => 'یک لینک، دو مقصد',
            'hint' => 'لینک داخلیِ دوآدرسی، برای هر کاربر بر اساس آی‌پی او یکی از دو آدرس را باز می‌کند. پس اگر دو همکار دو مقصد متفاوت دیدند، اول آی‌پی آن‌ها را بررسی کنید.',
        ],
        [
            'icon' => 'center_focus_strong',
            'chip' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'label' => 'فقط یک لینک می‌بیند',
            'hint' => 'کسی که لینک را از جست‌وجوی سراسری باز کند، فقط همان را می‌بیند. دکمهٔ بستن کنار «نتیجهٔ جستجو» بقیه را برمی‌گرداند.',
        ],
        [
            'icon' => 'image',
            'chip' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
            'label' => 'تصویر روی کارت',
            'hint' => 'اول تصویر بنر می‌آید. اگر نباشد آیکون، بعد «آیکون جایگزین» و در آخر یک نشانهٔ ساده.',
        ],
        [
            'icon' => 'apps',
            'chip' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'label' => 'نمای شبکه‌ای',
            'hint' => 'کاربر می‌تواند از نمای ریلی به نمای شبکه‌ای برود و همهٔ لینک‌ها را کنار هم ببیند. ۹ لینک اول با Alt و شماره‌شان باز می‌شوند. اگر یکی از این دو نما برای سازمان خاموش باشد، دکمهٔ انتخاب نما دیده نمی‌شود.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ «لینک‌ها» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        صفحهٔ «لینک‌های سازمان» سه بخش دارد: داخلی، خارجی و اخیراً باز شده. اگر کاربری بپرسد چرا لینک جای دیگری رفت، این توضیحات کمکتان می‌کند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">widgets</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">بخش‌های صفحهٔ کاربر</p>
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
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">tips_and_updates</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">نکاتی که کاربران ممکن است دربارهٔ آن‌ها بپرسند</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($nuggets as $n)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $n['chip'] }}">
                            <span class="material-symbols-rounded text-[22px]">{{ $n['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $n['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $n['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                پس از ساخت، ویرایش، حذف یا جابه‌جایی لینک، کاربر با باز کردن دوبارهٔ صفحه تغییر را می‌بیند.
            </p>
        </div>
    </div>
</div>
@php
    $panels = [
        [
            'icon' => 'campaign',
            'label' => 'کارتِ برگشت‌پذیر',
            'hint' => 'هر آگهی یک کارت است. رویِ کارت «عنوان، مدرک تحصیلی و توضیحات تکمیلی» دیده می‌شود؛ با زدن «مشاهده جزئیات»، پشت کارت باز می‌شود. سابقهٔ کاری، مهارت‌ها و دکمهٔ کپی پیوند آنجا دیده می‌شوند. با دکمهٔ بستنِ پشت کارت، کارت به روی اول برمی‌گردد.',
        ],
        [
            'icon' => 'verified',
            'label' => 'فیلتر فعال / بایگانی شده',
            'hint' => 'آگهی‌های جاری در «فعال» و آگهی‌های غیرفعال در «بایگانی شده» دیده می‌شوند. عدد کنار هر گزینه تعداد آگهی‌های آن بخش را نشان می‌دهد.',
        ],
        [
            'icon' => 'search',
            'label' => 'جستجو',
            'hint' => 'با عنوان، مهارت یا مدرک جست‌وجو کنید. نوشتن عبارت جست‌وجو، تمرکز روی یک آگهی را لغو می‌کند.',
        ],
        [
            'icon' => 'content_copy',
            'label' => 'کپی لینک ثبت‌نام',
            'hint' => 'روی پشتِ کارت، لینکِ آگهی در یک کادر فقط‌خواندنی نشان داده می‌شود و دکمهٔ کپی آن را در کلیپ‌بورد می‌گذارد. کاربر مستقیم روی لینک کلیک نمی‌کند — می‌تواند کپی کند و در مرورگر باز کند.',
        ],
        [
            'icon' => 'next_plan',
            'label' => 'حالت تمرکز',
            'hint' => 'با باز کردن آگهی از جست‌وجوی سراسری، فقط همان آگهی دیده می‌شود. برای دیدن فهرست دوباره، عبارت جست‌وجو یا فیلتر را تغییر دهید.',
        ],
    ];

    $avatars = [
        [
            'icon' => 'manage_accounts',
            'chip' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'label' => 'آقایان',
            'hint' => 'آگهی مخصوص آقایان — با عنوان «آقایان».',
        ],
        [
            'icon' => 'badge',
            'chip' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
            'label' => 'خانم‌ها',
            'hint' => 'آگهی مخصوص خانم‌ها — با عنوان «خانم‌ها».',
        ],
        [
            'icon' => 'group',
            'chip' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'label' => 'همه',
            'hint' => 'آگهی بدون محدودیت جنسیتی — با عنوان «همه».',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در صفحهٔ /ads چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        صفحهٔ <code class="px-1.5 py-0.5 rounded-md bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] font-mono text-[11px]">/ads</code> در پنل کاربر، آگهی‌های شغلی را به شکل کارت نشان می‌دهد. کاربر می‌تواند بین آگهی‌های فعال و بایگانی‌شده جابه‌جا شود، آگهی‌ها را جست‌وجو کند و پیوند هر آگهی را کپی کند.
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
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $p['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">group</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">آیکون کارت بر اساس جنسیت</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($avatars as $a)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $a['chip'] }}">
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
                اگر کاربر می‌گوید «آگهی را نمی‌بینم»، ابتدا ستون «وضعیت» همین مورد را بررسی کنید — «غیرفعال» در پنل کاربر همان «بایگانی شده» است و از فهرستِ فعال خارج می‌شود.
            </p>
        </div>
    </div>
</div>

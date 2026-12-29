@php
    $panels = [
        [
            'icon' => 'view_carousel',
            'label' => 'نمای خط زمانی',
            'hint' => 'گالری‌ها کنار هم چیده می‌شوند و کاربر آن‌ها را به چپ و راست می‌کشد. کنار هر کارت تاریخ و نوع آن دیده می‌شود و این نوار را می‌توان پنهان کرد.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'نشان شخصی',
            'hint' => 'کاربر گالری دلخواهش را نشان می‌کند و با «فقط نشان‌شده‌ها» سراغش می‌رود. نشان‌ها فقط در مرورگر خود او می‌مانند.',
        ],
        [
            'icon' => 'calendar_month',
            'label' => 'فیلتر ماه',
            'hint' => 'کاربر یک ماه را انتخاب می‌کند تا فقط گالری‌های همان ماه را ببیند. «همه ماه‌ها» فیلتر را برمی‌دارد.',
        ],
        [
            'icon' => 'photo_library',
            'label' => 'دیدن عکس و ویدیو',
            'hint' => 'هر کارت تا ۳ تصویر نشان می‌دهد و تعداد بقیه کنارش نوشته می‌شود. با زدن هر تصویر، همهٔ فایل‌ها بزرگ باز می‌شوند. در رایانه، بردن نشانگر روی ویدیو پیش‌نمایش آن را پخش می‌کند.',
        ],
        [
            'icon' => 'center_focus_strong',
            'label' => 'باز کردن از جست‌وجو',
            'hint' => 'اگر کاربر از جست‌وجوی سراسری یا اعلان گالری تازه وارد شود، فقط همان گالری را می‌بیند. با بستن «نتیجهٔ جستجو» بقیه برمی‌گردند.',
        ],
        [
            'icon' => 'tune',
            'label' => 'نمایش بیشتر',
            'hint' => 'گالری‌های قدیمی‌تر با دکمهٔ «نمایش بیشتر» می‌آیند.',
        ],
        [
            'icon' => 'visibility_off',
            'label' => 'گالری مخفی',
            'hint' => 'گالری غیرفعال پاک نمی‌شود، فقط کاربران آن را نمی‌بینند؛ حتی با پیوند مستقیم.',
        ],
        ...(tenantOff('gallery:wall') ? [] : [[
            'icon' => 'grid_view',
            'label' => 'نمای دیوار',
            'hint' => 'در رایانه و تبلت، کاربر می‌تواند عکس‌ها را فشرده و کنار هم ببیند، با عنوان و تاریخ زیر هر کدام. انتخابش تا وقتی وارد سامانه است می‌ماند.',
        ]]),
    ];

    $scope = [
        ['icon' => 'public', 'chip' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]', 'label' => 'عمومی', 'hint' => 'گالری برای همهٔ کاربران قابل دید است.'],
        ['icon' => 'lock', 'chip' => 'bg-[var(--md-sys-color-surface-container-high)] text-[var(--md-sys-color-on-surface)]', 'label' => 'تک‌واحدی', 'hint' => 'فقط کاربران همان واحد سازمانی می‌بینند.'],
        ['icon' => 'groups', 'chip' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]', 'label' => 'چندواحدی', 'hint' => 'کاربران همهٔ واحدهای اشتراک‌داده‌شده می‌بینند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ «گالری» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        کاربر گالری‌های عمومی و گالری‌های واحد خودش را می‌بیند، نه گالری‌های مخصوص واحدهای دیگر.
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
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">tune</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">آیکونِ گوشهٔ کارت — نوع دسترسی</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($scope as $r)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $r['chip'] }}">
                            <span class="material-symbols-rounded text-[22px]">{{ $r['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $r['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $r['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر کسی گالری‌ای را نمی‌بیند، وضعیت آن و واحدهای انتخاب‌شده را بررسی کنید.
            </p>
        </div>
    </div>
</div>

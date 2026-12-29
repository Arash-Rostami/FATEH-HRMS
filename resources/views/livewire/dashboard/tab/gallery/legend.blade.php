@php
    $tabs = [
        ['id' => 'access', 'icon' => 'lock', 'label' => 'دسترسی'],
        ['id' => 'timeline', 'icon' => 'view_carousel', 'label' => 'نوار تاریخ'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $tabs = array_map(fn ($t) => $t + ['alpine' => "tab = '{$t['id']}'", 'activeExpr' => "tab === '{$t['id']}'"], $tabs);

    $accessRows = [
        ['icon' => 'public', 'color' => 'sapphire', 'label' => 'عمومی', 'text' => 'همهٔ همکاران این گالری را می‌بینند.'],
        ['icon' => 'lock', 'color' => 'gold', 'label' => 'تک‌واحدی', 'text' => 'فقط همکاران یک واحد آن را می‌بینند.'],
        ['icon' => 'groups', 'color' => 'amethyst', 'label' => 'چندواحدی', 'text' => 'همکاران چند واحد مشخص آن را می‌بینند.'],
    ];

    $timelineRows = [
        ['icon' => 'view_carousel', 'color' => 'primary', 'label' => 'نمای خط زمانی', 'text' => 'گالری‌ها کنار هم چیده می‌شوند و با کشیدن به چپ و راست جابه‌جا می‌شوید. در رایانه، کنار هر کارت تاریخ رویداد و نوع آن (عکس، ویدیو یا هر دو) را می‌بینید. اگر صفحه شلوغ است، نوار تاریخ را پنهان کنید.'],
        ['icon' => 'calendar_month', 'color' => 'secondary', 'label' => 'فیلتر ماه', 'text' => 'دکمهٔ تقویم را بزنید و یک ماه را انتخاب کنید. «همه ماه‌ها» دوباره همه را نشان می‌دهد. در گوشی، از «ابزارهای بیشتر» با پیکان‌ها ماه را عوض کنید.'],
        ['icon' => 'center_focus_strong', 'color' => 'tertiary', 'label' => 'باز کردن از جست‌وجو', 'text' => 'اگر از جست‌وجوی سراسری به یک گالری بروید، فقط همان را می‌بینید. برای دیدن بقیه، × کنار «نتیجهٔ جستجو» را بزنید.'],
        ['icon' => 'bookmark', 'color' => 'secondary', 'label' => 'نشان کردن', 'text' => 'دکمهٔ «نشان کردن» روی کارت را بزنید و بعد با «فقط نشان‌شده‌ها» سراغشان بروید. نشان‌ها فقط در همین مرورگر می‌مانند.'],
        ...(tenantOff('gallery:wall') ? [] : [
            ['icon' => 'grid_view', 'color' => 'tertiary', 'label' => 'نمای دیوار', 'text' => 'در رایانه و تبلت، عکس‌ها را فشرده و کنار هم ببینید. روی تصویر بزنید تا بزرگ شود. عدد کنار «+» یعنی فایل‌های بیشتری هم هست. با بردن نشانگر روی تصویر، نام واحد دیده می‌شود.'],
        ]),
    ];

    $notes = [
        'اگر مدیر گالری را غیرفعال کند، دیگر آن را نمی‌بینید.',
        'هر کارت تا ۳ تصویر نشان می‌دهد. روی تصویر بزنید تا همهٔ عکس‌ها و فیلم‌های همان گالری باز شوند.',
        'در رایانه، نشانگر را روی ویدیو ببرید تا پیش‌نمایش آن پخش شود.',
        'برای دیدن گالری‌های قدیمی‌تر، «نمایش بیشتر» را بزنید. فیلتر ماه و «فقط نشان‌شده‌ها» فقط روی موارد نمایش‌داده‌شده کار می‌کنند.',
        'اگر عنوان یا توضیح کامل دیده نمی‌شود، «مشاهده بیشتر» را بزنید.',
    ];
@endphp

<div x-data="{ tab: 'access' }">
    <x-ui.buttons.tab-selector wire:key="gallery-legend-tabs" class="!w-full !mb-5 [&>button]:flex-1 [&>button]:justify-center" :tabs="$tabs"/>

    <div x-show="tab === 'access'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">نشان گوشهٔ هر کارت می‌گوید چه کسانی آن را می‌بینند. شما فقط گالری‌های عمومی و گالری‌های واحد خودتان را می‌بینید.</p>
        @foreach($accessRows as $row)
            @php
                $chipClasses = match ($row['color']) {
                    'sapphire' => 'bg-[var(--tool-sapphire-bg)] text-[var(--tool-sapphire-color)]',
                    'gold' => 'bg-[var(--tool-gold-bg)] text-[var(--tool-gold-color)]',
                    'amethyst' => 'bg-[var(--tool-amethyst-bg)] text-[var(--tool-amethyst-color)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'timeline'" x-cloak class="space-y-3">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1">در نمای خط زمانی، تازه‌ترین رویدادها اول دیده می‌شوند.</p>
        @foreach($timelineRows as $row)
            @php
                $chipClasses = match ($row['color']) {
                    'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                    'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @foreach($notes as $note)
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $note }}</p>
            </div>
        @endforeach
    </div>
</div>

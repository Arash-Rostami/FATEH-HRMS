@php
    $tabs = [
        ['id' => 'views', 'icon' => 'visibility', 'label' => 'نماها'],
        ['id' => 'sharing', 'icon' => 'share', 'label' => 'دسترسی و دانلود'],
        ['id' => 'timeline', 'icon' => 'search', 'label' => 'پیدا کردن'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $viewRows = [
        ['icon' => 'view_list', 'color' => 'secondary', 'label' => 'نمای فهرستی', 'text' => 'گزارش‌ها زیر هم می‌آیند، با تصویر کوچک، عنوان، خلاصه و تاریخ.'],
        ['icon' => 'slideshow', 'color' => 'primary', 'label' => 'نمای کارتی', 'text' => 'در رایانه، کارت‌ها کنار هم چیده می‌شوند و با کشیدن به چپ و راست جابه‌جا می‌شوید. با دکمهٔ «نوار تاریخ» می‌توانید تاریخ‌های کنار کارت‌ها را ببینید.'],
        ['icon' => 'phone_iphone', 'color' => 'tertiary', 'label' => 'در گوشی', 'text' => 'گزارش‌ها همیشه فهرستی‌اند. «فقط نشان‌شده‌ها» و راهنماها در «ابزارهای بیشتر» هستند.'],
        ['icon' => 'open_in_full', 'color' => 'primary', 'label' => 'جزئیات گزارش', 'text' => 'روی گزارش بزنید تا متن کامل و دکمهٔ دانلود باز شود. برای دیدن تصویر در اندازهٔ بزرگ، روی آن بزنید.'],
    ];

    $sharingRows = [
        ['icon' => 'share', 'color' => 'primary', 'label' => 'چه کسی می‌بیند؟', 'text' => 'گزارش یا برای همه است یا فقط برای چند واحد. شما فقط گزارش‌هایی را می‌بینید که برای همه یا واحد خودتان باشند.'],
        ['icon' => 'download', 'color' => 'secondary', 'label' => 'دانلود', 'text' => '«دانلود» فایل اصلی را می‌دهد: PDF، Word، Excel یا PowerPoint.'],
        ['icon' => 'bookmark', 'color' => 'primary', 'label' => 'نشان کردن', 'text' => 'کنار «دانلود»، «نشان کردن» را بزنید و بعد با «فقط نشان‌شده‌ها» سراغشان بروید. نشان‌ها فقط در همین مرورگر می‌مانند.'],
        ['icon' => 'keep', 'color' => 'secondary', 'label' => 'سنجاق‌شده', 'text' => 'گزارش‌های مهمی که مدیر سنجاق کرده، بالای فهرست و با نشان «سنجاق» می‌آیند.'],
        ['icon' => 'edit', 'color' => 'tertiary', 'label' => 'به‌روز شده', 'text' => 'این نشان یعنی گزارش بعد از ثبت تغییر کرده است.'],
        ['icon' => 'event_busy', 'color' => 'tertiary', 'label' => 'تاریخ انقضا', 'text' => 'گزارش‌ها می‌توانند مهلت داشته باشند. بعد از مهلت، از فهرست برداشته می‌شوند.'],
    ];

    $timelineRows = [
        ['icon' => 'search', 'color' => 'secondary', 'label' => 'جست‌وجو', 'text' => 'دکمهٔ شناور «جستجو و فیلتر» پایین صفحه را بزنید. جست‌وجو هم در عنوان و هم در متن گزارش می‌گردد.'],
        ['icon' => 'category', 'color' => 'primary', 'label' => 'فیلتر واحد', 'text' => 'در پنجرهٔ بازشده، «جستجو و فیلتر» را بزنید و یک واحد را انتخاب کنید. «همه» فیلتر را برمی‌دارد.'],
        ['icon' => 'history', 'color' => 'secondary', 'label' => 'گزارش‌های اخیر', 'text' => 'در نمای فهرستی، ۶ گزارشی که آخر باز کرده‌اید بالای صفحه می‌مانند. «پاک کردن» این فهرست را خالی می‌کند.'],
        ['icon' => 'expand_more', 'color' => 'primary', 'label' => 'نمایش بیشتر', 'text' => 'هر بار ۱۰ گزارش دیگر می‌آورد، تا سقف ۱۰۰ گزارش. برای بقیه، جست‌وجو کنید.'],
    ];

    $notes = [
        'اگر گزارشی را پیدا نمی‌کنید، شاید غیرفعال یا منقضی شده باشد، یا برای واحد شما نباشد.',
        'تاریخ هر گزارش، تاریخ خود گزارش است (مثلاً ماه مربوط به آن). اگر ثبت نشده باشد، تاریخ بارگذاری را می‌بینید.',
        'از جست‌وجوی سراسری هم می‌توانید مستقیم سراغ یک گزارش بروید.',
        ...(tenantOff('knowledge:media') ? [] : ['برای رفتن به «رسانه»، در منوی اصلی از گروه «دانش سازمانی» وارد آن شوید.']),
    ];
@endphp

<div x-data="{ tab: 'views' }">
    <div class="flex flex-wrap gap-y-1 p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($tabs as $tab)
            <button
                type="button"
                @click="tab = '{{ $tab['id'] }}'"
                :class="tab === '{{ $tab['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 py-2 rounded-xl text-[11px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[18px]">{{ $tab['icon'] }}</span>
                <span class="leading-tight text-center">{{ $tab['label'] }}</span>
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'views'" x-cloak class="space-y-3">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">صفحه با نمای فهرستی باز می‌شود. در رایانه می‌توانید از بالای صفحه «نمای کارتی» را انتخاب کنید.</p>
        @foreach($viewRows as $row)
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

    <div x-show="tab === 'sharing'" x-cloak class="space-y-3">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">دیدن، دانلود و نشان‌های روی گزارش.</p>
        @foreach($sharingRows as $row)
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

    <div x-show="tab === 'timeline'" x-cloak class="space-y-3">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1">سریع‌تر به گزارش دلخواهتان برسید.</p>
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

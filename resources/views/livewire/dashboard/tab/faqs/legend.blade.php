@php
    $tabs = [
        ['id' => 'search', 'icon' => 'search', 'label' => 'جستجو و فیلتر'],
        ['id' => 'view', 'icon' => 'expand_more', 'label' => 'نمایش پاسخ‌ها'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $tabs = array_map(fn ($t) => $t + ['alpine' => "tab = '{$t['id']}'", 'activeExpr' => "tab === '{$t['id']}'"], $tabs);

    $searchRows = [
        ['icon' => 'search', 'color' => 'primary', 'label' => 'جست‌وجو', 'text' => 'دکمهٔ جست‌وجو در پایین صفحه را بزنید و چند کلمه از پرسش یا پاسخ را بنویسید.'],
        ['icon' => 'sell', 'color' => 'secondary', 'label' => 'دسته‌بندی', 'text' => 'در کادر جست‌وجو، «جستجو و فیلتر» را باز کنید و یک دسته را انتخاب کنید. «همه» دوباره همهٔ دسته‌ها را نشان می‌دهد.'],
        ['icon' => 'apartment', 'color' => 'tertiary', 'label' => 'واحد', 'text' => 'همان‌جا می‌توانید فقط پرسش‌های یک واحد را ببینید. با بردن موس روی دکمه، نام کامل واحد را می‌بینید.'],
        ['icon' => 'restart_alt', 'color' => 'primary', 'label' => 'حذف فیلترها', 'text' => 'دکمهٔ «حذف فیلترها» جست‌وجو، دسته و واحد را یک‌جا پاک می‌کند و فهرست کامل برمی‌گردد.'],
    ];

    $viewRows = [
        ['icon' => 'expand_more', 'color' => 'primary', 'label' => 'دیدن پاسخ', 'text' => 'روی پرسش بزنید تا پاسخ باز شود و دوباره بزنید تا بسته شود. لینک‌های داخل پاسخ در زبانهٔ جدید باز می‌شوند.'],
        ['icon' => 'center_focus_strong', 'color' => 'tertiary', 'label' => 'آمدن از جست‌وجوی سراسری', 'text' => 'اگر پرسشی را از جست‌وجوی سراسری باز کنید، فقط همان را با پاسخش می‌بینید. برای دیدن بقیه، دکمهٔ بستن کنار «نتیجهٔ جستجو» را بزنید.'],
        ...(tenantOff('faq:card') ? [] : [['icon' => 'grid_view', 'color' => 'primary', 'label' => 'نمای کارتی و فهرستی', 'text' => 'در رایانه می‌توانید یکی از این دو نما را انتخاب کنید. در گوشی همیشه فهرست می‌بینید.']]),
        ['icon' => 'bookmark', 'color' => 'secondary', 'label' => 'نشان کردن', 'text' => 'پاسخ را باز کنید و دکمهٔ نشان را بزنید. با «فقط نشان‌شده‌ها» فقط همین پرسش‌ها را می‌بینید. اگر پرسشی نیست، اول «نمایش بیشتر» را بزنید. نشان‌ها فقط در همین مرورگر می‌مانند.'],
        ['icon' => 'content_copy', 'color' => 'tertiary', 'label' => 'کپی', 'text' => 'دکمهٔ کپی در بخش پاسخ، متن پرسش و پاسخ را کپی می‌کند.'],
        ['icon' => 'edit_calendar', 'color' => 'secondary', 'label' => 'تاریخ هر پرسش', 'text' => '«ثبت» یعنی پرسش از روز ثبتش تغییری نکرده است. «به‌روزرسانی» یعنی بعداً ویرایش شده و تاریخ آخرین تغییر را می‌بینید.'],
        ['icon' => 'view_list', 'color' => 'primary', 'label' => 'نمایش بیشتر', 'text' => 'اول ' . convertToPersian('10') . ' پرسش می‌آید و هر بار زدن «نمایش بیشتر»، ' . convertToPersian('10') . ' پرسش دیگر اضافه می‌کند.'],
    ];

    $notes = [
        'همهٔ پرسش‌ها، چه عمومی و چه مربوط به یک واحد، برای همه دیده می‌شوند.',
        'ثبت و ویرایش پرسش‌ها با مدیر سامانه است. اگر پاسخی درست نیست، به او خبر دهید.',
        ...(tenantOff('mcp') || tenantOff('faq:mcp') ? [] : ['اگر دستیار هوش مصنوعی خودتان را به سامانه وصل کرده باشید، می‌تواند این پرسش‌ها را بخواند، ولی نمی‌تواند تغییرشان دهد.']),
    ];
@endphp

<div x-data="{ tab: 'search' }">
    <x-ui.buttons.tab-selector wire:key="faq-legend-tabs" class="!w-full !mb-5 [&>button]:flex-1 [&>button]:justify-center" :tabs="$tabs"/>

    <div x-show="tab === 'search'" x-cloak class="space-y-3">
        @foreach($searchRows as $s)
            @php
                $chipClasses = match ($s['color']) {
                    'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                    'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                    'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $s['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $s['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $s['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'view'" x-cloak class="space-y-3">
        @foreach($viewRows as $s)
            @php
                $chipClasses = match ($s['color']) {
                    'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                    'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                    'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $s['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $s['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $s['text'] }}</p>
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

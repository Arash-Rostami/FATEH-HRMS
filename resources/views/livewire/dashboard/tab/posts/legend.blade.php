@php
    $tabs = [
        ['id' => 'pins', 'icon' => 'keep', 'label' => 'سنجاق و فهرست'],
        ['id' => 'read', 'icon' => 'new_releases', 'label' => 'برچسب و خوانده‌شدن'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $tabs = array_map(fn ($t) => $t + ['alpine' => "tab = '{$t['id']}'", 'activeExpr' => "tab === '{$t['id']}'"], $tabs);

    $pinRows = [
        ['icon' => 'keep', 'color' => 'tertiary', 'label' => 'سنجاق‌شده', 'text' => 'اینجا فقط جدیدترین اعلان سنجاق‌شده را می‌بینید. در نمای کارتی برچسب «مهم» دارد و در نمای فهرستی برچسب «سنجاق». سنجاق‌های قبلی در فهرست نمی‌آیند.'],
        ['icon' => 'feed', 'color' => 'primary', 'label' => 'تازه‌ترین‌ها', 'text' => 'اعلان‌ها از جدید به قدیم چیده شده‌اند. می‌توانید «نمای کارتی» یا «نمای فهرستی» را انتخاب کنید؛ در گوشی، این دو گزینه در منوی «ابزارهای بیشتر» کنار عنوان هستند. «نمایش بیشتر» هر بار تا ' . convertToPersian('3') . ' اعلان دیگر می‌آورد.'],
        ['icon' => 'open_in_full', 'color' => 'secondary', 'label' => 'متن کامل', 'text' => 'روی اعلان یا «ادامه مطلب» بزنید تا متن کامل در پنجرهٔ کناری باز شود. با زدن روی تصویر، آن را تمام‌صفحه می‌بینید.'],
        ['icon' => 'lock', 'color' => 'error', 'label' => 'چه کسی می‌بیند', 'text' => 'اعلان عمومی را همه می‌بینند. اعلان ویژهٔ یک واحد را فقط همکاران همان واحد می‌بینند. اعلان غیرفعال به هیچ‌کس نشان داده نمی‌شود.'],
        ['icon' => 'bookmark', 'color' => 'secondary', 'label' => 'نشان کردن', 'text' => 'اعلانی را که می‌خواهید بعداً پیدا کنید «نشان» کنید و با «فقط نشان‌شده‌ها» آن‌ها را ببینید. نشان‌ها فقط در همین مرورگر می‌مانند.'],
        ['icon' => 'share', 'color' => 'primary', 'label' => 'اشتراک‌گذاری', 'text' => 'در پایین متن کامل، «اشتراک‌گذاری» را بزنید تا عنوان و خلاصهٔ اعلان را کپی کنید یا با ایمیل بفرستید.'],
    ];

    $readRows = [
        ['icon' => 'new_releases', 'color' => 'primary', 'label' => 'برچسب «جدید»', 'text' => 'اعلانی که هنوز ' . convertToPersian('30') . ' روز از انتشارش نگذشته، برچسب «جدید» دارد. بعد از آن برچسب برداشته می‌شود ولی خود اعلان می‌ماند.'],
        ['icon' => 'check_circle', 'color' => 'tertiary', 'label' => 'برچسب «دیده شد»', 'text' => 'اعلان نخوانده پس‌زمینهٔ رنگی دارد. وقتی متن کامل را باز کنید، رنگ برداشته می‌شود و برچسب «دیده شد» می‌گیرد.'],
        ['icon' => 'mark_chat_unread', 'color' => 'secondary', 'label' => 'نقطهٔ منو و اعلان', 'text' => 'با انتشار اعلان تازه، نقطهٔ کنار «اعلانات» روشن می‌شود و در زنگ بالای صفحه خبرتان می‌کنند. فقط کنار زدن آن خبر کافی نیست؛ نقطه وقتی خاموش می‌شود که اعلان را باز کنید.'],
    ];

    $notes = [
        'کادر جستجو در عنوان و متن اعلان‌ها می‌گردد. اعلانی که اجازهٔ دیدنش را ندارید در نتیجه‌ها هم نمی‌آید.',
        'وقتی صفحه را باز می‌کنید، فهرست خودش تا اعلان‌های نخوانده باز می‌شود (حداکثر ' . convertToPersian('30') . ' اعلان). اگر نخوانده‌ای پایین‌تر مانده، «نمایش بیشتر» را بزنید.',
        'از جستجوی سراسری سامانه هم می‌توانید اعلان را پیدا کنید و مستقیم باز کنید.',
    ];
@endphp

<div x-data="{ tab: 'pins' }">
    <x-ui.buttons.tab-selector wire:key="posts-legend-tabs" class="!w-full !mb-5 [&>button]:flex-1 [&>button]:justify-center" :tabs="$tabs"/>

    <div x-show="tab === 'pins'" x-cloak class="space-y-3">
        @foreach($pinRows as $s)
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

    <div x-show="tab === 'read'" x-cloak class="space-y-3">
        @foreach($readRows as $s)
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

@php
    $tabs = [
        ['id' => 'pins', 'icon' => 'keep', 'label' => 'سنجاق و فهرست'],
        ['id' => 'read', 'icon' => 'new_releases', 'label' => 'برچسب و خوانده‌شدن'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $pinRows = [
        ['icon' => 'keep', 'color' => 'tertiary', 'label' => 'اعلان سنجاق‌شده', 'text' => 'در بخش «اعلان سنجاق‌شده»، تازه‌ترین اعلانی را می‌بینید که مدیر سنجاق کرده است. این اعلان برچسب «مهم» دارد. اعلان‌های سنجاق‌شدهٔ دیگر در فهرست می‌مانند.'],
        ['icon' => 'feed', 'color' => 'primary', 'label' => 'تازه‌ترین‌ها', 'text' => 'اعلان‌ها از جدیدترین به قدیمی‌ترین مرتب شده‌اند. برای تغییر چیدمان، «نمای کارتی» یا «نمای فهرستی» را انتخاب کنید. در گوشی، این گزینه‌ها در منوی «⋯» کنار عنوان هستند. «نمایش بیشتر» هر بار تا ' . convertToPersian('3') . ' اعلان دیگر نشان می‌دهد.'],
        ['icon' => 'open_in_full', 'color' => 'secondary', 'label' => 'صفحهٔ جزئیات', 'text' => 'با کلیک روی کارت یا «ادامه مطلب»، یک پنل از کنار باز می‌شود: تصویر بزرگ، عنوان، تاریخ، نویسنده و متن کامل. دکمهٔ بزرگ‌نمایی، تصویر را تمام‌صفحه نشان می‌دهد و با ESC یا کلیک بیرون بسته می‌شود.'],
        ['icon' => 'lock', 'color' => 'error', 'label' => 'دسترسی', 'text' => 'اطلاعیهٔ عمومی را همه می‌بینند. اطلاعیهٔ محدود فقط برای همکاران واحدهای مخاطب نمایش داده می‌شود. اطلاعیهٔ غیرفعال از دسترس کاربران خارج می‌شود.'],
        ['icon' => 'bookmark', 'color' => 'secondary', 'label' => 'نشان کردن اعلان', 'text' => 'در فهرست تازه‌ترین‌ها، «نشان کردن» را روی اعلان بزنید. برای دیدن اعلان‌هایی که نشان کرده‌اید، «فقط نشان‌شده‌ها» را روشن کنید. نشان‌ها در همین مرورگر می‌مانند.'],
        ['icon' => 'share', 'color' => 'primary', 'label' => 'اشتراک‌گذاری', 'text' => 'در جزئیات، «اشتراک‌گذاری» را بزنید تا متن را کپی کنید یا با ایمیل بفرستید.'],
    ];

    $readRows = [
        ['icon' => 'new_releases', 'color' => 'primary', 'label' => 'برچسب «جدید»', 'text' => 'اعلانی که کمتر از ' . convertToPersian('30') . ' روز از انتشارش می‌گذرد، برچسب «جدید» می‌گیرد. این برچسب فقط روی کارت‌های تازه است؛ اعلان قدیمی‌تر از ' . convertToPersian('30') . ' روز هیچ برچسبی نمی‌گیرد.'],
        ['icon' => 'check_circle', 'color' => 'tertiary', 'label' => 'برچسب «دیده شد»', 'text' => 'اعلان خوانده‌نشدهٔ تازه با یک حلقهٔ درخشان دورش مشخص است. به‌محض باز کردن صفحهٔ جزئیات، حلقه برداشته می‌شود، برچسب از «جدید» به «دیده شد» تغییر می‌کند و از شمارش خوانده‌نشده خارج می‌شود.'],
        ['icon' => 'mark_chat_unread', 'color' => 'secondary', 'label' => 'نشانگر منو و اعلان', 'text' => 'با انتشار اطلاعیهٔ تازه، نقطهٔ کنار «اعلانات» روشن می‌شود و اعلان دریافت می‌کنید. بستن اعلان، اطلاعیه را خوانده‌شده نمی‌کند؛ برای ثبت مشاهده، خود اطلاعیه را باز کنید.'],
    ];

    $notes = [
        'جستجوی بالای صفحه در عنوان و متن اعلانات انجام می‌شود و هم نوار سنجاق و هم فهرست را محدود می‌کند؛ اعلانی که اجازهٔ دیدنش را ندارید در نتیجه‌ها هم نمی‌آید.',
        'بخش «اعلان سنجاق‌شده» فقط جدیدترین اعلان سنجاق‌شده را نشان می‌دهد.',
        'برچسب «جدید» پس از ' . convertToPersian('30') . ' روز از روی اعلان برداشته می‌شود. خود اعلان در فهرست می‌ماند.',
        'خوانده‌شدن فقط با باز کردن صفحهٔ جزئیات ثبت می‌شود؛ کلیک روی زنگوله یا رد کردن آن، اعلان را «دیده شد» نمی‌کند.',
        'نقطهٔ منوی «اعلانات» تا وقتی اعلان تازه و خوانده‌نشده‌ای که به آن دسترسی دارید هست روشن می‌ماند؛ فهرست به‌طور خودکار تا ' . convertToPersian('30') . ' اعلان اول را باز می‌کند؛ اگر اعلان خوانده‌نشده‌ای پایین‌تر بود، «نمایش بیشتر» را بزنید.',
        'دکمهٔ «نمایش بیشتر» فقط وقتی اعلان بیشتری برای بارگذاری هست دیده می‌شود؛ با رسیدن به انتهای فهرست به‌طور خودکار حذف می‌شود.',
    ];
@endphp

<div x-data="{ tab: 'pins' }">
    <div class="flex p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/30">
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
            <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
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
            <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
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

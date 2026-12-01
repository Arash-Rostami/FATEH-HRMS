@php
    $tabs = [
        ['id' => 'search', 'icon' => 'search', 'label' => 'جستجو و فیلتر'],
        ['id' => 'view', 'icon' => 'expand_more', 'label' => 'نمایش پاسخ‌ها'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $searchRows = [
        ['icon' => 'search', 'color' => 'primary', 'label' => 'جستجو در پرسش و پاسخ', 'text' => 'بخشی از پرسش یا پاسخ را بنویسید تا موارد مرتبط را ببینید.'],
        ['icon' => 'sell', 'color' => 'secondary', 'label' => 'فیلتر دسته‌بندی', 'text' => 'با انتخاب دسته، پرسش‌های مرتبط با آن نمایش داده می‌شوند. بخشی از نام دسته نیز برای تطبیق کافی است؛ برای مثال «مال» با «مالی» مطابقت دارد. انتخاب دسته، نمایش تک‌پرسش را لغو می‌کند.'],
        ['icon' => 'apartment', 'color' => 'tertiary', 'label' => 'فیلتر واحد', 'text' => 'برای محدودکردن پرسش‌ها، واحد مورد نظر را انتخاب کنید. با نگه‌داشتن نشانگر روی دکمه، نام کامل واحد نمایش داده می‌شود. گزینهٔ «همه» فیلتر واحد را لغو می‌کند.'],
        ['icon' => 'restart_alt', 'color' => 'primary', 'label' => 'حذف فیلترها', 'text' => 'برای برگشتن به فهرست کامل، «حذف فیلترها» را بزنید. عبارت جست‌وجو و فیلترهای دسته و واحد پاک می‌شوند.'],
    ];

    $viewRows = [
        ['icon' => 'expand_more', 'color' => 'primary', 'label' => 'باز و بسته شدن', 'text' => 'روی پرسش بزنید تا پاسخ باز شود. با زدن دوباره بسته می‌شود. پیوندهای پاسخ در زبانهٔ جدید مرورگر باز می‌شوند.'],
        ['icon' => 'center_focus_strong', 'color' => 'tertiary', 'label' => 'نمایش تک‌پرسش', 'text' => 'با انتخاب پرسش از جستجوی سراسری، فقط همان پرسش و پاسخ بازشدهٔ آن نمایش داده می‌شود. برای مشاهدهٔ سایر پرسش‌ها، جستجو یا فیلتر را تغییر دهید.'],
        ['icon' => 'bookmark', 'color' => 'secondary', 'label' => 'نشان کردن پرسش', 'text' => 'در بخش پاسخ، «نشان کردن» را بزنید. برای دیدن پرسش‌هایی که نشان کرده‌اید، «فقط نشان‌شده‌ها» را روشن کنید. نشان‌ها در همین مرورگر می‌مانند.'],
        ['icon' => 'content_copy', 'color' => 'tertiary', 'label' => 'کپی پرسش و پاسخ', 'text' => 'در بخش پاسخ، «کپی» را بزنید تا بتوانید متن سادهٔ پرسش و پاسخ را جای دیگری بچسبانید.'],
        ['icon' => 'edit_calendar', 'color' => 'secondary', 'label' => 'برچسب ثبت/به‌روزرسانی', 'text' => 'برچسبِ هر کارت می‌گوید پرسش «ثبت» شده (هرگز ویرایش نشده، با تاریخ ایجاد) یا «به‌روزرسانی» شده (حداقل یک‌بار ویرایش، با تاریخ آخرین ویرایش و رنگ متفاوت).'],
        ['icon' => 'view_list', 'color' => 'primary', 'label' => 'بارگذاری بیشتر', 'text' => 'فهرست با ' . convertToPersian('10') . ' ردیف شروع می‌شود و دکمهٔ «بارگذاری بیشتر» هر بار ' . convertToPersian('10') . ' ردیف دیگر می‌آورد. در حالت تمرکز، اندازهٔ صفحه به ' . convertToPersian('50') . ' ردیف افزایش می‌یابد.'],
    ];

    $notes = [
        'پرسش‌های عمومی و پرسش‌های همهٔ واحدها در فهرست دیده می‌شوند. برای دیدن پرسش‌های یک واحد، همان واحد را انتخاب کنید.',
        'ثبت و ویرایش پرسش‌ها بر عهدهٔ مدیر سامانه است. اگر پاسخی نادرست است، به مدیر سامانه اطلاع دهید.',
        'اگر پرسشی را از جست‌وجوی سراسری باز کرده‌اید، جست‌وجوی تازه یا تغییر فیلتر دسته‌بندی یا واحد، فهرست نتیجه‌های جدید را نشان می‌دهد.',
        'تاریخِ روی برچسب هر کارت شمسی است و نشان می‌دهد پرسش کِی ثبت یا آخرین‌بار ویرایش شده — نه زمانِ بازدیدِ شما.',
    ];
@endphp

<div x-data="{ tab: 'search' }">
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

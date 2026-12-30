@php
    $items = [
        ['icon' => 'key', 'label' => 'نام ستون در خروجی', 'hint' => 'خودکار ساخته می‌شود. پس از نخستین انتشار، نام ستون و نوع فیلد قفل می‌شوند.'],
        ['icon' => 'content_copy', 'label' => 'راهنما و تکثیر فیلد', 'hint' => 'زیر هر فیلد می‌توان متن راهنما نوشت. نسخهٔ تکثیرشده نام ستون تازه می‌گیرد و به انتهای فهرست می‌رود؛ شرط‌هایی را که باید به آن اشاره کنند دوباره تنظیم کنید.'],
        ['icon' => 'table_rows', 'label' => 'جدول (چند ردیف)', 'hint' => 'برای ردیف‌هایی که تعدادشان معلوم نیست. ستون‌ها را همان‌جا تعریف کنید. جدول درون جدول ممکن نیست.'],
        ['icon' => 'visibility', 'label' => 'نمایش شرطی', 'hint' => 'شرط فقط می‌تواند به فیلدی که بالاتر آمده اشاره کند. اگر ترتیب را عوض کنید، شرط‌ها و محاسبه‌ها را دوباره ببینید.'],
        ['icon' => 'calculate', 'label' => 'محاسبه', 'hint' => 'فقط از فهرست آماده انتخاب می‌شود و از فیلدهای بالاتر استفاده می‌کند. برای محاسبه با «مقدار عددی گزینه»، همهٔ گزینه‌ها باید عدد داشته باشند.'],
        ['icon' => 'functions', 'label' => 'جمع کل', 'hint' => 'محاسبهٔ «جمع کل» مقدار یک فیلد را در گزارش‌های قبلی و همین گزارش جمع می‌زند. با «جمع کل جدا برای هر» مشخص کنید کدام گزارش‌ها با هم جمع شوند؛ خالی یعنی همهٔ گزارش‌های فرم. روی صفحه گزارش‌های در انتظار تأیید هم حساب می‌شوند، ولی خروجی فقط گزارش‌های تأییدشده را دارد. اگر این تفکیک را بعد از ثبت گزارش‌ها اضافه یا عوض کنید، گزارش‌های قبلی در جمع تازه حساب نمی‌شوند.'],
        ['icon' => 'history', 'label' => 'پر شدن خودکار از گزارش قبلی', 'hint' => 'فیلد با مقدار گزارش قبلی پر می‌شود و کاربر می‌تواند آن را اصلاح کند. ستون‌های جدول این گزینه را ندارند. انتشار رد می‌شود اگر منبع هم‌نوع نباشد (عددها با هم سازگارند) یا از «جمع کل» به دست آمده باشد؛ فیلد وابسته به «جمع کل» شرط نمایش یا ورودی جمع کل دیگر هم نمی‌شود.'],
        ['icon' => 'schedule', 'label' => 'مهلت ثبت', 'hint' => 'برای محدود کردن تاریخ گزارش، «فیلد تاریخ گزارش» (الزامی و بدون شرط) و «مهلت ثبت پس از تاریخ گزارش» را تعیین کنید. پس از مهلت، فقط با اجازهٔ مسئول گزارش‌ها می‌توان ثبت کرد.'],
        ['icon' => 'rule', 'label' => 'فقط یک گزارش برای هر', 'hint' => 'تعیین می‌کند برای هر فرد، تاریخ یا مقدار فیلد فقط یک گزارش ثبت شود. فقط فیلدهای الزامی و بدون شرط در فهرست می‌آیند.'],
        ['icon' => 'checklist', 'label' => 'مشکلات پیش از انتشار', 'hint' => 'صفحهٔ مشاهدهٔ فرم ایرادهایی را که جلوی انتشار را می‌گیرند فهرست می‌کند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">فیلدهای فرم را به همان ترتیبی بچینید که باید پر شوند</p>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">construction</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">ساخت فیلدها</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($items as $item)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $item['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $item['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $item['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

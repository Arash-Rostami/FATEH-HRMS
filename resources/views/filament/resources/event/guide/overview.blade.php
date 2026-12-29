@php
    $fields = [
        [
            'icon' => 'label',
            'label' => 'عنوان',
            'tag' => 'نمایشی',
            'hint' => 'نام رویداد در تقویم. باید پر شود و حداکثر ۲۵۵ کاراکتر است. در جدول فقط ۵۰ کاراکتر اول دیده می‌شود؛ برای دیدن بقیه، موس را روی آن نگه دارید.',
        ],
        [
            'icon' => 'subject',
            'label' => 'توضیحات',
            'tag' => 'نمایشی',
            'hint' => 'جزئیات، محل یا دستور جلسه، حداکثر ۳۰۰۰ کاراکتر. عبارت مخصوص قرعه‌کشی را در ابتدای آن ننویسید. در رویدادهای رزرو، اینجا «جلسه برنامه‌ریزی شده از طریق سیستم رزرواسیون» و شمارهٔ رزرو نوشته می‌شود؛ آن را تغییر ندهید.',
        ],
        [
            'icon' => 'calendar_month',
            'label' => 'تاریخ و ساعت',
            'tag' => 'زمان‌بندی',
            'hint' => 'تاریخ شمسی و ساعت رویداد را وارد کنید. ساعت پیش‌فرض ۰۸:۰۰ است.',
        ],
        [
            'icon' => 'lock',
            'label' => 'خصوصی',
            'tag' => 'دسترسی',
            'hint' => 'رویداد عمومی را همه می‌بینند. رویداد خصوصی را فقط صاحب آن و کسانی که با آن‌ها به اشتراک گذاشته شده می‌بینند. با روشن کردن این کلید، باید «مخاطب» را انتخاب کنید.',
        ],
        [
            'icon' => 'person',
            'label' => 'مخاطب',
            'tag' => 'دسترسی',
            'hint' => 'فقط برای رویداد خصوصی است. این کاربر صاحب رویداد می‌شود و می‌تواند در تقویم خودش آن را ویرایش یا حذف کند.',
        ],
        [
            'icon' => 'alarm',
            'label' => 'یادآوری',
            'tag' => 'اختیاری',
            'hint' => '۱، ۲، ۳، ۶، ۱۲ یا ۲۴ ساعت قبل. از آن لحظه، زمان‌سنج کسانی که رویداد را می‌بینند شمارش معکوس را شروع می‌کند و سر ساعت رویداد زنگ می‌زند. رویداد عمومی برای همه زنگ می‌زند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">هر رویداد عمومی یا خصوصی است و می‌تواند شمارش معکوس داشته باشد</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        رویدادها را مدیر می‌سازد، کاربر در بخش «تقویم» ثبت می‌کند، یا رزرو جلسه و برد وظایف خودکار می‌سازند. اینجا می‌توانید آن‌ها را ببینید، فیلتر و مدیریت کنید و خروجی اکسل بگیرید. رویدادهای قرعه‌کشی اینجا نیستند و از خود فید مدیریت می‌شوند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلدهای هر رویداد</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($fields as $f)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $f['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-[var(--md-sys-color-surface-container-high)] text-[var(--md-sys-color-on-surface)]">
                                {{ $f['tag'] }}
                            </span>
                        </div>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $f['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                جدول بر اساس تاریخ رویداد مرتب است و دیرترین تاریخ بالاتر می‌آید.
            </p>
        </div>
    </div>
</div>
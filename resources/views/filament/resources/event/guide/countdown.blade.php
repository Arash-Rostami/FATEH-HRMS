@php
    $parts = [
        [
            'icon' => 'hourglass_top',
            'label' => 'بنر شمارش معکوس',
            'hint' => 'وقتی شمارش معکوس یک رویداد را روشن کنید، هر کاربر نزدیک‌ترین رویداد آینده‌ای را که می‌تواند ببیند و شمارش معکوسش روشن است، در بالای صفحه‌های پنل کاربری می‌بیند. در هر لحظه فقط یک رویداد نشان داده می‌شود.',
        ],
        [
            'icon' => 'lock',
            'label' => 'رویداد خصوصی',
            'hint' => 'شمارش معکوس رویداد خصوصی فقط برای سازنده و کسانی که رویداد با آن‌ها به اشتراک گذاشته شده نمایش داده می‌شود. اگر زمان آن زودتر از رویداد عمومی باشد، برای همین افراد جای آن را می‌گیرد.',
        ],
        [
            'icon' => 'celebration',
            'label' => 'حالت شاد / سوگواری',
            'hint' => 'دو حالت دارید: «شاد» و «سوگواری». در حالت سوگواری، افشان کاغذ و جلوه‌های شاد به‌طور خودکار غیرفعال می‌شوند — برای یادبودها و ایام سوگواری مناسب است.',
        ],
        [
            'icon' => 'auto_awesome',
            'label' => 'پاشیدن کاغذرنگی',
            'hint' => 'وقتی زمان رویداد فرا برسد، کاغذرنگی پاشیده می‌شود. این گزینه در ابتدا روشن است، اما در حالت سوگواری اجرا نمی‌شود.',
        ],
        [
            'icon' => 'format_quote',
            'label' => 'پیام‌های متناوب',
            'hint' => 'فهرستی از پیام‌های کوتاه (حداکثر ' . convertToPersian('8') . ' پیام) که در بنر شمارش معکوس به‌صورت چرخشی نمایش داده می‌شوند. پیام‌های خالی به‌صورت خودکار حذف می‌شوند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">hourglass_top</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">شمارش معکوس بنری است که از نزدیک‌ترین رویداد آیندهٔ قابل مشاهده برای هر کاربر ساخته می‌شود</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        در فرم رویداد می‌توانید شمارش معکوس را فعال کنید و حال‌وهوا، جلوهٔ شادی و پیام‌های آن را تنظیم کنید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">اجزای شمارش معکوس</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($parts as $p)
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
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">cached</span>
                شمارش معکوس فعال تا {{ convertToPersian('60') }} (جمله بازنویسی شود:) اگر بعد از ویرایش رویداد، شمارش معکوس بلافاصله تغییر نکرد، حداکثر تا یک دقیقهٔ دیگر خودکار به‌روز می‌شود.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">visibility</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">تجربهٔ کاربر</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">schedule</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">بنر شمارش معکوس</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">کاربر بنر شمارش معکوس را در بالای پنل کاربری می‌بیند — عنوان رویداد، زمان باقی‌مانده و پیام‌های متناوب. کاربر می‌تواند آن را برای همان روز ببندد؛ فردا دوباره ظاهر می‌شود.</p>
                </div>
            </div>
        </div>
    </div>
</div>
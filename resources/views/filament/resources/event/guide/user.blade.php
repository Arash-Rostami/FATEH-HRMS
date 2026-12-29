@php
    $panels = [
        [
            'icon' => 'calendar_month',
            'label' => 'زبانهٔ تقویم',
            'hint' => 'نمای ماهانه، هفتگی و روزانه دارد. در نمای ماهانه، تقویم شمسی سمت چپ و رویدادهای روز انتخاب‌شده سمت راست است. تولدها، سالگردهای همکاری، تعطیلی‌ها و یادآورها هم همان‌جا دیده می‌شوند.',
        ],
        [
            'icon' => 'lock',
            'label' => 'چه کسانی رویداد را می‌بینند',
            'hint' => 'همهٔ کاربران رویداد عمومی را می‌بینند. رویداد خصوصی را فقط سازنده و کسانی که رویداد با آن‌ها به اشتراک گذاشته شده است می‌بینند.',
        ],
        [
            'icon' => 'edit',
            'label' => 'مالکیت و ویرایش',
            'hint' => 'فقط صاحب رویداد می‌تواند آن را ویرایش، حذف یا به اشتراک بگذارد و بقیه فقط می‌بینند. صاحب رویداد می‌تواند پیوند مستقیم آن را هم کپی کند.',
        ],
        [
            'icon' => 'event_seat',
            'label' => 'رزروها در تقویم',
            'hint' => 'رزروهای فعال هر کاربر (صندلی، خودرو، جلسه و غیره) در تقویم خودش دیده می‌شود. رزرو جلسه یک رویداد خصوصی می‌سازد که طرف مقابل هم می‌بیند. کاربر برای تغییر یا لغو باید به بخش «رزرو» برود.',
        ],
        [
            'icon' => 'alarm',
            'label' => 'یادآوری و بنر شمارش معکوس',
            'hint' => 'با یادآوری، زمان‌سنج کاربر پیش از رویداد شمارش را شروع می‌کند و سر ساعت زنگ می‌زند. اگر شمارش معکوس رویداد روشن باشد، بنر آن بالای صفحه‌ها می‌آید و کاربر می‌تواند آن را تا فردا ببندد.',
        ],
        [
            'icon' => 'notifications_active',
            'label' => 'نقطهٔ کنار «تقویم» در منو',
            'hint' => 'وقتی رویداد مشترکی تا ۲۴ ساعت دیگر باشد، یا امروز تولد یا سالگرد همکاری باشد، نقطه روشن می‌شود و با باز کردن تقویم تا فردا خاموش می‌ماند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ تقویم چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        کاربر در بخش «تقویم» رویداد می‌سازد، ویرایش و حذف می‌کند و به اشتراک می‌گذارد. اگر کسی دربارهٔ دیدن یا تغییر رویداد سؤال داشت، اینجا را ببینید. خود کاربر هم در همان بخش راهنما دارد.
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
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $p['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر کاربر نمی‌تواند رویدادی را تغییر دهد، یا صاحب آن نیست یا رویداد از رزرو، برد وظایف یا قرعه‌کشی آمده و باید از همان‌جا تغییر کند.
            </p>
        </div>
    </div>
</div>
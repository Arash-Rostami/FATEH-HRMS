@php
    $hosts = [
        ['icon' => 'dashboard', 'label' => 'برد وظایف', 'hint' => 'دکمهٔ یادآوری روی کارت هر وظیفه.'],
        ['icon' => 'workspaces', 'label' => 'پروژه‌ها', 'hint' => 'زنگ یادآوری در سربرگ پروژه و روی هر پروژه در فهرست کناری.'],
        ['icon' => 'support_agent', 'label' => 'تیکت پشتیبانی', 'hint' => 'دکمهٔ یادآوری در ردیف تیکت‌ها و در صفحهٔ جزئیات تیکت.'],
        ['icon' => 'description', 'label' => 'اسناد (DMS)', 'hint' => 'دکمهٔ یادآوری روی هر ردیف سند در جدول اسناد.'],
        ['icon' => 'event', 'label' => 'رزرو منابع', 'hint' => 'دکمهٔ یادآوری روی رزرو در فهرست و تاریخچهٔ رزروها.'],
        ['icon' => 'video_library', 'label' => 'رسانه', 'hint' => 'دکمهٔ یادآوری روی رسانه در بخش دانش.'],
        ['icon' => 'lightbulb', 'label' => 'پیشنهادها', 'hint' => 'دکمهٔ یادآوری روی هر پیشنهاد در فهرست.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در پنل خود چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        زنگ یادآوری (<span class="material-symbols-rounded text-[14px] align-middle">alarm</span>) در بالای صفحه، همهٔ یادآوری‌های کاربر را نشان می‌دهد؛ چه به موردی وصل باشند و چه یادداشت آزاد باشند. در هفت بخش برنامه هم برای هر مورد دکمهٔ یادآوری هست.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">category</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">هفت بخش دارای دکمهٔ یادآوری</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($hosts as $h)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $h['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $h['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $h['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">schedule</span>
                یادآوری‌ای که به یک مورد وصل شده فقط برای سازنده‌اش دیده می‌شود؛ دو کاربر روی یک مورد مشترک، یادآوری یکدیگر را نمی‌بینند.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">edit</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">پنجرهٔ یادآوری — دو زبانه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                    <span class="material-symbols-rounded text-[22px]">list</span>
                </span>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">زبانهٔ «فهرست»</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">کاربر می‌تواند یادآوری‌ها را بر اساس موعد یا وضعیت پیدا کند و از همان فهرست آن‌ها را انجام‌شده ثبت کند، اعلان را عقب بیندازد، یا یادآوری را ویرایش و حذف کند.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                    <span class="material-symbols-rounded text-[22px]">add_circle</span>
                </span>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">زبانهٔ «ثبت یادآوری جدید»</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">عنوان (با پیشنهاد خودکار از عناوین پیشین کاربر)، یادداشت، تاریخ و ساعت سررسید، تکرار و روش‌های اطلاع‌رسانی.</p>
                </div>
            </div>
        </div>
    </div>
</div>

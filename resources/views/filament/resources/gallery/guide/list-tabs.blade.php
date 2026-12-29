@php
    $tabs = [
        ['label' => 'همه', 'hint' => 'همهٔ گالری‌ها.'],
        ['label' => 'دارای تاریخ رویداد', 'hint' => 'گالری‌هایی که تاریخ رویداد دارند.'],
        ['label' => 'بدون تاریخ رویداد', 'hint' => 'گالری‌هایی که هنوز تاریخ ندارند.'],
        ['label' => 'فعال و غیرفعال', 'hint' => 'دو زبانهٔ جدا برای گالری‌هایی که کاربران می‌بینند و گالری‌هایی که پنهان‌اند.'],
    ];
    $filters = [
        ['label' => 'وضعیت', 'hint' => 'همه، فقط فعال‌ها یا فقط غیرفعال‌ها.'],
        ['label' => 'دسترسی', 'hint' => 'گالری‌های عمومی یا گالری‌های مخصوص واحدها.'],
        ['label' => 'نوع اشتراک', 'hint' => 'تک‌واحدی یا چندواحدی.'],
        ['label' => 'واحد سازمانی', 'hint' => 'همهٔ گالری‌هایی که آن واحد می‌بیند و برایش انتخاب شده‌اند.'],
        ['label' => 'بازهٔ تاریخ رویداد', 'hint' => 'گالری‌هایی که تاریخشان بین دو تاریخ شمسی است.'],
    ];
    $groups = [
        ['label' => 'بر اساس واحد سازمانی', 'hint' => 'گالری‌های هر واحد کنار هم می‌آیند و گالری‌های بدون واحد زیر «عمومی».'],
        ['label' => 'بر اساس وضعیت', 'hint' => 'فعال‌ها و غیرفعال‌ها جدا می‌شوند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">filter_alt</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">زبانه‌ها و فیلترها برای پیدا کردن سریع‌تر گالری</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        زبانه‌ها گالری‌ها را بر اساس تاریخ رویداد و وضعیت جدا می‌کنند. اگر به آن‌ها نیاز ندارید، در تنظیمات نمایش خود خاموششان کنید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">tab</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">زبانه‌های فهرست</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($tabs as $t)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">tab</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $t['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $t['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">filter_list</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلترها و گروه‌بندی</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($filters as $f)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">filter_list</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $f['hint'] }}</p>
                    </div>
                </div>
            @endforeach
            @foreach($groups as $g)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">folder</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $g['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $g['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                تعداد گالری‌های هر زبانه کنار نام آن نوشته شده است.
            </p>
        </div>
    </div>
</div>
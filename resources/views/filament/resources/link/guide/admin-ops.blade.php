@php
    $ops = [
        ['icon' => 'visibility', 'label' => 'مشاهده', 'hint' => 'همهٔ اطلاعات لینک و تاریخ ساخت و آخرین تغییر آن را نشان می‌دهد، بدون امکان تغییر.'],
        ['icon' => 'edit', 'label' => 'ویرایش', 'hint' => 'فرم لینک را باز می‌کند. کادر آی‌پی‌ها فقط وقتی «آدرس داخلی» را پر کرده باشید دیده می‌شود.'],
        ['icon' => 'delete', 'label' => 'حذف', 'hint' => 'لینک و تصویرهایش برای همیشه پاک می‌شوند و دیگر کاربران آن را نمی‌بینند. چند لینک را هم می‌توانید یک‌جا حذف کنید.'],
        ['icon' => 'download', 'label' => 'خروجی اکسل', 'hint' => 'چند لینک را انتخاب کنید و خروجی بگیرید. فایل شامل عنوان، آدرس‌ها، نوع، ترتیب، توضیحات، تاریخ ساخت و داشتن مسیریابی هوشمند است.'],
    ];
    $tabs = [
        ['label' => 'همه', 'hint' => 'همهٔ لینک‌ها.'],
        ['label' => 'داخلی', 'hint' => 'فقط لینک‌های داخلی، همراه با تعدادشان.'],
        ['label' => 'خارجی', 'hint' => 'فقط لینک‌های خارجی، همراه با تعدادشان.'],
    ];
    $filters = [
        ['label' => 'نوع لینک', 'hint' => 'فقط لینک‌های داخلی یا خارجی را نشان می‌دهد.'],
        ['label' => 'مسیریابی هوشمند', 'hint' => 'لینک‌هایی را نشان می‌دهد که آدرس داخلی دارند یا ندارند.'],
    ];
    $groups = [
        ['label' => 'گروه‌بندی بر اساس نوع', 'hint' => 'لینک‌های داخلی و خارجی را زیر هم دسته می‌کند. هر دسته باز و بسته می‌شود.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کار شما در این صفحه: تعریف لینک‌ها، تنظیم مسیریابی و کنترل ترتیب نمایش</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف جدول یک لینک است و سه دکمهٔ مشاهده، ویرایش و حذف دارد. برای لینک تازه، دکمهٔ «افزودن مورد» بالای صفحه را بزنید. برای تغییر ترتیب، دکمهٔ مرتب‌سازی بالای جدول را بزنید و ردیف‌ها را بکشید. ستون‌های آدرس و آیکون در ابتدا پنهان‌اند و از دکمهٔ ستون‌ها دیده می‌شوند. جست‌وجوی بالای پنل هم لینک را با عنوان، آدرس یا توضیحات پیدا می‌کند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">عملیات روی هر ردیف</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($ops as $op)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $op['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $op['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $op['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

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
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">filter_alt</span>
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
                اگر زبانه‌های بالای جدول را نمی‌بینید، در تنظیمات حساب خود «نمایش زبانه‌های آمار و فیلتر» را روشن کنید.
            </p>
        </div>
    </div>
</div>
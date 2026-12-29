@php
    $ops = [
        [
            'icon' => 'add_circle',
            'label' => 'ساخت رویداد',
            'hint' => 'دکمهٔ «رویداد جدید» در بالای صفحه را بزنید و تاریخ شمسی و ساعت را وارد کنید. اگر «خصوصی» را روشن کنید، «مخاطب» را هم انتخاب کنید.',
        ],
        [
            'icon' => 'edit',
            'label' => 'مشاهده و ویرایش',
            'hint' => '«مشاهده» همهٔ اطلاعات رویداد را نشان می‌دهد و «ویرایش» فرم را باز می‌کند. رویدادهای برد وظایف از اینجا تغییر نمی‌کنند؛ آن‌ها را در برد وظایف ویرایش کنید.',
        ],
        [
            'icon' => 'group',
            'label' => 'بخش اشتراک‌ها',
            'hint' => 'اگر رویدادی به اشتراک گذاشته شده باشد، در صفحهٔ ویرایش آن فهرست گیرنده، فرستنده و تاریخ را می‌بینید. با دکمهٔ «لغو اشتراک‌گذاری» می‌توانید یک مورد را بردارید. دیدن و لغو این فهرست به اجازهٔ دسترسی نیاز دارد.',
        ],
        [
            'icon' => 'delete',
            'label' => 'حذف رویداد',
            'hint' => 'تکی یا گروهی. بنر شمارش معکوس هم همراهش به‌روز می‌شود. رویداد رزرو بعداً دوباره ساخته می‌شود؛ برای حذف همیشگی، رزرو را لغو کنید.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'رویدادهای انتخاب‌شده را در فایل اکسل بگیرید: شناسه، عنوان، توضیحات، مخاطب، تاریخ شمسی، عمومی یا خصوصی و تاریخ ایجاد.',
        ],
        [
            'icon' => 'search',
            'label' => 'جستجوی سراسری',
            'hint' => 'با عنوان، توضیحات یا نام مخاطب جستجو کنید؛ با انتخاب نتیجه، صفحهٔ ویرایش باز می‌شود.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">عملیات مدیریتی شما روی رویدادها</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        می‌توانید رویداد بسازید، ویرایش و حذف کنید، اشتراک‌ها را ببینید و خروجی اکسل بگیرید. رویدادهای رزرو از توضیحشان («جلسه برنامه‌ریزی شده از طریق سیستم رزرواسیون») شناخته می‌شوند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">کارهای قابل انجام</p>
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
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $op['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                تغییر رویداد رزرو از اینجا ماندگار نیست؛ با تغییر خود رزرو دوباره بازنویسی می‌شود. رزرو را از بخش «رزرو» تغییر دهید یا لغو کنید.
            </p>
        </div>
    </div>
</div>

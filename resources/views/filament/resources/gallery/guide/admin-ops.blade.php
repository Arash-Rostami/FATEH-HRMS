@php
    $ops = [
        [
            'icon' => 'visibility',
            'label' => 'مشاهده',
            'hint' => 'عنوان، توضیحات، واحد، وضعیت، تعداد فایل‌ها و تاریخ‌ها را می‌بینید. تا ۱۲ تصویر نمایش داده می‌شود و ویدیوها همان‌جا پخش می‌شوند.',
        ],
        [
            'icon' => 'edit',
            'label' => 'ویرایش',
            'hint' => 'عنوان، تاریخ، مخاطبان، وضعیت، توضیحات و فایل‌ها را تغییر دهید. از دو کادر واحد فقط یکی پر می‌شود و انتخاب یکی، دیگری را خالی می‌کند.',
        ],
        [
            'icon' => 'delete',
            'label' => 'حذف',
            'hint' => 'گالری و همهٔ عکس‌ها و ویدیوهای آن برای همیشه پاک می‌شوند. چند گالری را هم می‌توانید یک‌جا حذف کنید.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'گالری‌ها را انتخاب کنید و از «عملیات گروهی» خروجی اکسل بگیرید. خروجی شامل شناسه، عنوان، توضیحات، واحد، تاریخ رویداد، تعداد فایل‌ها و تاریخ ثبت است.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت و فعال‌سازی گروهی',
            'hint' => 'گالری تازه فعال است. اگر آن را غیرفعال کنید، کاربران دیگر آن را نمی‌بینند ولی در پنل مدیریت می‌ماند. چند گالری را هم می‌توانید از «عملیات گروهی» فعال یا غیرفعال کنید. خبر گالری تازه فقط به مخاطبان آن می‌رسد.',
        ],
    ];
    $search = [
        ['icon' => 'search', 'label' => 'جستجوی سراسری پنل', 'hint' => 'گالری را با عنوان، توضیحات یا نام واحد پیدا کنید. با انتخاب نتیجه، صفحهٔ ویرایش آن باز می‌شود.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کار شما در این صفحه: بارگذاری گالری، تعیین دسترسی و نظارت بر محتوا</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف جدول یک گالری است و سه دکمه دارد: مشاهده، ویرایش و حذف. گالری تازه را از بالای صفحه بسازید.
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
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">search</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">جستجوی سراسری پنل</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($search as $s)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                            <span class="material-symbols-rounded text-[20px]">{{ $s['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $s['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $s['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                واحد سازمانی هر گالری را می‌توانید در جدول ببینید.
            </p>
        </div>
    </div>
</div>
@php
    $areas = [
        [
            'icon' => 'keep',
            'label' => 'نوار سنجاق‌شده',
            'hint' => 'فقط جدیدترین اعلان سنجاق‌شده اینجا می‌آید. در نمای کارتی، کارت بزرگی با برچسب «مهم» است و اگر سنجاقی نباشد پیام خوشامد دیده می‌شود. در نمای فهرستی، اولین ردیف است.',
        ],
        [
            'icon' => 'bookmark',
            'label' => 'نشان شخصی',
            'hint' => 'کاربر می‌تواند اعلان‌ها را برای خودش نشان کند و با «فقط نشان‌شده‌ها» دوباره پیدایشان کند. نشان‌ها در همان مرورگر می‌مانند. اعلان سنجاق‌شده دکمهٔ نشان ندارد.',
        ],
        [
            'icon' => 'feed',
            'label' => 'فهرست تازه‌ترین‌ها',
            'hint' => 'اعلان‌های دیگر از جدید به قدیم می‌آیند. کاربر بین نمای کارتی و فهرستی انتخاب می‌کند (اگر هر دو نما فعال باشند) و انتخابش به خاطر سپرده می‌شود. «نمایش بیشتر» هر بار ' . convertToPersian('3') . ' اعلان دیگر می‌آورد و کادر جستجو در عنوان و متن می‌گردد.',
        ],
        [
            'icon' => 'new_releases',
            'label' => 'برچسب «جدید» و «دیده شد»',
            'hint' => 'تا ' . convertToPersian('30') . ' روز پس از انتشار، اعلان برچسب «جدید» دارد و وقتی کاربر آن را باز کند «دیده شد» می‌شود. اعلان‌های قدیمی‌تر برچسبی ندارند.',
        ],
        [
            'icon' => 'open_in_full',
            'label' => 'متن کامل',
            'hint' => 'با زدن روی اعلان، تصویر، تاریخ، نویسنده و متن کامل در پنجرهٔ کناری باز می‌شود. تصویر را می‌توان تمام‌صفحه دید و با «اشتراک‌گذاری» عنوان و خلاصه را کپی کرد یا ایمیل زد.',
        ],
        [
            'icon' => 'lock',
            'label' => 'اعلان غیرفعال یا ویژهٔ واحد',
            'hint' => 'کاربر فقط اعلان‌های فعالی را می‌بیند که عمومی‌اند یا برای واحد خودش. بقیه در فهرست، شمارش و جستجو نمی‌آیند و با پیوند مستقیم هم باز نمی‌شوند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ «اعلانات» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        بخش «اعلانات» دو قسمت دارد: «سنجاق‌شده» و «تازه‌ترین‌ها». اینجا می‌بینید کاربر چه چیزی پیش رویش دارد.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">view_carousel</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">رفتارهای کلیدی از دید کاربر</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($areas as $a)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $a['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $a['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $a['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر چند اعلان را سنجاق کنید، کاربر فقط جدیدترین را می‌بیند و بقیه در فهرست تازه‌ترین‌ها هم نمی‌آیند. بهتر است هر بار فقط یک اعلان سنجاق باشد.
            </p>
        </div>
    </div>
</div>

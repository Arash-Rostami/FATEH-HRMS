@php
    $fields = [
        [
            'icon' => 'title',
            'label' => 'عنوان',
            'tag' => 'محتوایی',
            'hint' => 'تیتر خبر یا اعلان. می‌توانید آن را رنگی یا پررنگ کنید یا پیوند و فهرست بگذارید. حداکثر ' . convertToPersian('700') . ' کاراکتر.',
        ],
        [
            'icon' => 'subject',
            'label' => 'محتوا',
            'tag' => 'محتوایی',
            'hint' => 'متن کامل اعلان. می‌توانید از رنگ، تیتر، چیدمان متن، فهرست، جدول، نقل‌قول، پیوند و خط جداکننده استفاده کنید. کدهای ناامن هنگام ذخیره خودکار پاک می‌شوند. حداکثر ' . convertToPersian('50000') . ' کاراکتر.',
        ],
        [
            'icon' => 'image',
            'label' => 'تصویر',
            'tag' => 'عمومی',
            'hint' => 'تصویر اصلی اعلان، حداکثر ' . convertToPersian((string) intdiv((int) config('uploads.image'), 1024)) . ' مگابایت و از نوع jpg، png، gif یا webp. پیش از ذخیره می‌توانید آن را برش دهید.',
        ],
        [
            'icon' => 'push_pin',
            'label' => 'سنجاق‌شده',
            'tag' => 'کلیدی',
            'hint' => 'اعلان را در بخش «سنجاق‌شده» پنل کاربر می‌گذارد. کاربر فقط جدیدترین سنجاق را می‌بیند و سنجاق‌های قبلی در فهرست او نمی‌آیند؛ برای برگرداندن آن‌ها سنجاقشان را بردارید.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'فعال و مخاطبان',
            'tag' => 'کلیدی',
            'hint' => 'اعلان غیرفعال از دید کاربران پنهان است. اگر بخشی را انتخاب نکنید همه اعلان را می‌بینند؛ با انتخاب واحد، فقط همکاران همان واحدها.',
        ],
        [
            'icon' => 'person',
            'label' => 'نویسنده',
            'tag' => 'سیستمی',
            'hint' => 'کسی که اعلان را ساخته خودکار ثبت می‌شود و قابل تغییر نیست. نام او در نمای فهرستی، کارت سنجاق‌شده و متن کامل دیده می‌شود.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">campaign</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">«اعلانات» جای انتشار خبرهای سازمان است</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        خبر یا اعلان را اینجا بنویسید و اگر مهم است سنجاقش کنید. کاربران آن را در بخش «اعلانات» می‌بینند و می‌توانند برای دیگران بفرستند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلدهای هر اعلان</p>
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
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $f['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                در خلاصهٔ اعلان‌ها و نتیجهٔ جستجو، متن بدون رنگ و قالب‌بندی نشان داده می‌شود؛ قالب کامل در صفحهٔ متن کامل دیده می‌شود.
            </p>
        </div>
    </div>
</div>
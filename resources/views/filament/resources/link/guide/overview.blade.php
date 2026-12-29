@php
    $mbImage = convertToPersian((string) intdiv((int) config('uploads.image'), 1024));
    $mbIcon = convertToPersian((string) intdiv((int) config('uploads.icon'), 1024));
    $fields = [
        [
            'icon' => 'badge',
            'label' => 'عنوان',
            'tag' => 'نمایشی',
            'hint' => 'نامی که کاربران زیر تصویر لینک می‌بینند. حتماً پرش کنید.',
        ],
        [
            'icon' => 'subject',
            'label' => 'توضیحات',
            'tag' => 'نمایشی',
            'hint' => 'اختیاری است. کاربران با بردن موس روی لینک آن را می‌بینند و جست‌وجو هم پیدایش می‌کند. حداکثر ۱۹۱ کاراکتر.',
        ],
        [
            'icon' => 'swap_horiz',
            'label' => 'نوع لینک',
            'tag' => 'جایگاه نمایش',
            'hint' => '«داخلی» یا «خارجی». بخشِ نمایش لینک را مشخص می‌کند و مسیریابی هوشمند فقط برای لینک داخلی کار می‌کند. انتخابش الزامی است.',
        ],
        [
            'icon' => 'link',
            'label' => 'آدرس خارجی',
            'tag' => 'آدرس',
            'hint' => 'آدرس کامل، مثل https://example.com. حتماً پرش کنید. برای ایمیل و تلفن می‌توانید از mailto: و tel: استفاده کنید. حداکثر ۱۹۱ کاراکتر.',
        ],
        [
            'icon' => 'apartment',
            'label' => 'آدرس داخلی',
            'tag' => 'مسیریابی هوشمند',
            'hint' => 'اختیاری است و فقط در لینک داخلی اثر دارد. کاربران داخل شبکهٔ سازمان به این آدرس می‌روند. اگر پرش کنید، باید آی‌پی‌های شبکه را هم وارد کنید.',
        ],
        [
            'icon' => 'reorder',
            'label' => 'ترتیب نمایش',
            'tag' => 'ترتیب',
            'hint' => 'عددی از ۰ تا ۱۰۰ که پیش‌فرضش ۰ است. عدد کمتر زودتر دیده می‌شود. می‌توانید ردیف‌های جدول را هم بکشید.',
        ],
        [
            'icon' => 'image',
            'label' => 'تصویر بنر و آیکون',
            'tag' => 'تصویر',
            'hint' => 'هر دو الزامی‌اند. تصویر بنر روی کارت لینک دیده می‌شود (حداکثر ' . $mbImage . ' مگابایت، اندازهٔ پیشنهادی ۱۲۰۰×۶۳۰). آیکون تصویر کوچکی است برای وقتی که بنر نباشد (حداکثر ' . $mbIcon . ' مگابایت، ۱۲۸×۱۲۸).',
        ],
        [
            'icon' => 'badge',
            'label' => 'توضیح تصویر بنر',
            'tag' => 'نمایشی',
            'hint' => 'یک جملهٔ کوتاه دربارهٔ تصویر، برای کسانی که تصویر را نمی‌بینند. اگر خالی باشد، عنوان لینک به‌جایش می‌آید. حداکثر ۱۹۱ کاراکتر.',
        ],
        [
            'icon' => 'badge',
            'label' => 'آیکون جایگزین',
            'tag' => 'نمایشی',
            'hint' => 'اختیاری است. یک نشانه از فهرست که فقط وقتی لینک نه تصویر بنر دارد و نه آیکون، روی کارت می‌آید.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">هر لینک یک میان‌بر است که در صفحهٔ «لینک‌ها» پنل کاربری نمایش داده می‌شود</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        لینک‌هایی که اینجا می‌سازید در صفحهٔ «لینک‌های سازمان» کاربران دیده می‌شوند. اگر یک لینک داخلی دو آدرس دارد (برای داخل و بیرون شبکه)، زبانهٔ «مسیریابی هوشمند» را ببینید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">اطلاعات هر لینک</p>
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
                لینک «خارجی» همیشه به «آدرس خارجی» می‌رود، حتی اگر آدرس داخلی هم داشته باشد. برای استفاده از دو آدرس، نوع را «داخلی» بگذارید.
            </p>
        </div>
    </div>
</div>
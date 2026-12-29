@php
    $fields = [
        [
            'icon' => 'sell',
            'label' => 'دسته‌بندی',
            'tag' => 'موضوعی',
            'hint' => 'موضوع پرسش، مثل «حقوق» یا «مرخصی». حتماً انتخابش کنید. اگر در فهرست نیست، با دکمهٔ افزودن بسازیدش.',
        ],
        [
            'icon' => 'forum',
            'label' => 'پرسش',
            'tag' => 'محتوایی',
            'hint' => 'حداکثر ' . convertToPersian('1000') . ' کاراکتر، با امکان رنگ، پررنگ کردن، لینک و فهرست. کوتاه بنویسید؛ کاربران حداکثر ' . convertToPersian('300') . ' کاراکتر اول آن را می‌بینند.',
        ],
        [
            'icon' => 'article',
            'label' => 'پاسخ',
            'tag' => 'محتوایی',
            'hint' => 'حداکثر ' . convertToPersian('5000') . ' کاراکتر. می‌توانید تیتر، رنگ، فهرست، جدول و لینک بگذارید. با انتخاب متن، دکمه‌های قالب‌بندی کنارش ظاهر می‌شوند. ستون پاسخ در جدول ابتدا پنهان است.',
        ],
        [
            'icon' => 'person',
            'label' => 'ثبت‌کننده',
            'tag' => 'سیستمی',
            'hint' => 'کسی که پرسش را ساخته است. خودکار پر می‌شود و قابل تغییر نیست.',
        ],
        [
            'icon' => 'apartment',
            'label' => 'واحد',
            'tag' => 'اختیاری',
            'hint' => 'فقط به کاربران کمک می‌کند پرسش‌های یک واحد را جدا ببینند و دسترسی را محدود نمی‌کند. اگر خالی باشد، پرسش «عمومی» است.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">«پرسش متداول» پاسخ آماده‌ای است برای سؤالی که همکاران زیاد می‌پرسند</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        پرسش و پاسخی که اینجا می‌نویسید، در صفحهٔ «پرسش‌های متداول» کاربران دیده می‌شود و می‌توانند در آن جست‌وجو کنند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلدهای هر پرسش متداول</p>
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
                هنگام ذخیره، کدهای ناامن خودکار از متن پاک می‌شوند و ظاهر نوشته حفظ می‌شود.
            </p>
        </div>
    </div>
</div>
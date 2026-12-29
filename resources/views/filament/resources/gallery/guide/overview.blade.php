@php
    $mbImage = convertToPersian((string) intdiv((int) config('uploads.image'), 1024));
    $mbVideo = convertToPersian((string) intdiv((int) config('uploads.video'), 1024));
    $fields = [
        [
            'icon' => 'label',
            'label' => 'عنوان',
            'tag' => 'الزامی',
            'hint' => 'نامی که کاربر روی کارت و در جست‌وجو می‌بیند. حداکثر ۲۵۵ کاراکتر.',
        ],
        [
            'icon' => 'event',
            'label' => 'تاریخ رویداد',
            'tag' => 'اختیاری',
            'hint' => 'تاریخ شمسی همان رویداد. جدول و پنل کاربر از تازه‌ترین تاریخ مرتب می‌شوند.',
        ],
        [
            'icon' => 'collections',
            'label' => 'محتوا',
            'tag' => 'الزامی',
            'hint' => 'تا ' . convertToPersian((string) config('uploads.max_files.gallery')) . ' عکس و ویدیو را یک‌جا بارگذاری کنید. عکس (JPG، PNG، GIF یا WebP) تا ' . $mbImage . ' مگابایت و ویدیو (MP4، WebM یا MOV) تا ' . $mbVideo . ' مگابایت. با کشیدن، ترتیب فایل‌ها را عوض کنید.',
        ],
        [
            'icon' => 'subject',
            'label' => 'توضیحات',
            'tag' => 'اختیاری',
            'hint' => 'توضیح کوتاه دربارهٔ رویداد، حداکثر ۲۰۰۰ کاراکتر. کاربر آن را روی کارت می‌بیند.',
        ],
        [
            'icon' => 'share',
            'label' => 'واحد سازمانی',
            'tag' => 'دسترسی',
            'hint' => 'تعیین کنید چه کسی گالری را ببیند: یک واحد، چند واحد، یا همه (هر دو کادر خالی). توضیح بیشتر در «دسترسی و اشتراک».',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">photo_library</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">هر مورد یک «گالری» از تصاویر و ویدیوهاست</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        برای هر رویداد یک گالری بسازید و عکس‌ها و ویدیوهایش را در آن بگذارید. کاربران آن‌ها را در زبانهٔ «گالری» می‌بینند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">table</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">فیلدهای هر گالری</p>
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
                ترتیبی که اینجا می‌چینید، همان ترتیب نمایش برای کاربر است.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">linked_services</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">عکس و ویدیو در پنل مدیریت</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">image</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">تصویر کوچک در جدول</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">اولین فایل گالری در جدول نشان داده می‌شود. اگر ویدیو باشد، این خانه خالی می‌ماند؛ پس بهتر است عکس را اول بگذارید.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">videocam</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">ویدیوها در صفحهٔ جزئیات</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">در «مشاهده» می‌توانید ویدیوها را پخش کنید. تا ۱۲ تصویر هم همان‌جا دیده می‌شود.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[20px]">photo</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">تعداد فایل‌ها</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">عددی که در جدول می‌بینید، جمع عکس‌ها و ویدیوهاست.</p>
                </div>
            </div>
        </div>
    </div>
</div>
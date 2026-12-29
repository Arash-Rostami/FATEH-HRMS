@php
    $areas = [
        [
            'icon' => 'video_library',
            'label' => 'کتابخانهٔ رسانه',
            'hint' => 'کاربر رسانه‌هایی را می‌بیند که برای او منتشر شده‌اند و با جست‌وجو، فیلتر و «پخش‌های اخیر» سریع پیدایشان می‌کند.',
        ],
        [
            'icon' => 'smart_display',
            'label' => 'راهنمای ویدیویی بخش‌ها',
            'hint' => 'کنار عنوان بخش دکمهٔ «راهنمای ویدیویی» دیده می‌شود (در گوشی، داخل «ابزارهای بیشتر») و ویدیو را در زبانهٔ تازهٔ مرورگر باز می‌کند.',
        ],
        [
            'icon' => 'play_circle',
            'label' => 'پخش با نوار پایین',
            'hint' => 'نوار پایین صفحه توقف، ده ثانیه عقب و جلو و رفتن به جلسهٔ قبل و بعد را دارد. اگر کاربر از «رسانه» بیرون برود، پخش متوقف می‌شود.',
        ],
        [
            'icon' => 'history',
            'label' => 'ادامه از آخرین توقف',
            'hint' => 'جلسهٔ نیمه‌کاره کمی قبل از محل توقف ادامه پیدا می‌کند و جلسهٔ تمام‌شده از اول پخش می‌شود. عقب‌رفتن، درصد پیشرفت را کم نمی‌کند.',
        ],
        [
            'icon' => 'lock',
            'label' => 'جلسهٔ در انتظار انتشار',
            'hint' => 'تاریخ انتشار کنار جلسه نوشته می‌شود. فایل از روز انتشار برای پخش و دانلود در دسترس است.',
        ],
        [
            'icon' => 'notes',
            'label' => 'توضیح هر جلسه',
            'hint' => 'اگر جلسه منتشر شده و توضیح دارد، با انتخاب یا پخش آن، عنوان و توضیح جلسه زیر توضیح سری دیده می‌شود.',
        ],
        [
            'icon' => 'subtitles',
            'label' => 'متن و بخش‌های جلسه',
            'hint' => 'اگر متن یا بخش‌ها بارگذاری شده باشد، کاربر در «متن جلسه» جست‌وجو می‌کند و با زدن هر سطر به همان لحظه می‌رود.',
        ],
        [
            'icon' => 'bookmark_add',
            'label' => 'یادداشت و فرستادن لحظه',
            'hint' => 'کاربر برای هر لحظه یادداشت شخصی می‌گذارد که فقط خودش می‌بیند، و پیوند همان لحظه را برای همکار می‌فرستد.',
        ],
        [
            'icon' => 'folder_open',
            'label' => 'گزارش‌های مرتبط',
            'hint' => 'کاربر در «گزارش‌های مرتبط» می‌تواند فایل گزارش‌هایی را بگیرد که اجازهٔ دیدنشان را دارد.',
        ],
        [
            'icon' => 'smart_display',
            'label' => 'پخش ویدیویی',
            'hint' => 'ویدیو بالای صفحه پخش می‌شود. دکمه‌های پخش هنگام توقف یا با بردن نشانگر روی ویدیو ظاهر می‌شوند.',
        ],
        [
            'icon' => 'download',
            'label' => 'دانلود جلسه',
            'hint' => 'اگر فایل جلسه در دسترس باشد، دکمهٔ دانلود کنار آن دیده می‌شود.',
        ],
        [
            'icon' => 'monitoring',
            'label' => 'پیشرفت من',
            'hint' => 'کاربر درصد پیشرفت و تعداد جلسه‌های تمام‌شده را می‌بیند. شما همین‌ها را برای همه در «پیشرفت یادگیری» دارید.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در صفحهٔ «رسانه» چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        کاربر فقط رسانه‌هایی را می‌بیند که فعال‌اند، منقضی نشده‌اند و واحد او به آن‌ها دسترسی دارد. اگر چیزی را پیدا نمی‌کند، همین سه مورد و تاریخ انتشار را بررسی کنید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">show_chart</span>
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
                جست‌وجوی بالای فهرست، نام جلسه‌ها را هم پیدا می‌کند.
            </p>
        </div>
    </div>

    <div class="flex items-start gap-4 rounded-2xl bg-[var(--md-sys-color-tertiary-container)] p-5">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-on-tertiary-container)] mt-0.5">help</span>
        <p class="text-[12px] leading-relaxed font-bold text-[var(--md-sys-color-on-tertiary-container)]">
            برای پرسش‌های مربوط به پخش و کار با رسانه، کاربر می‌تواند راهنمای بالای صفحهٔ «رسانه» را باز کند.
        </p>
    </div>
</div>

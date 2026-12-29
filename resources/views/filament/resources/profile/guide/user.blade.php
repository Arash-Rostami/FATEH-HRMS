@php
    $d10 = convertToPersian((string) intdiv((int) config('uploads.document'), 1024));
    $d11 = convertToPersian('11');
    $d90 = convertToPersian('90');
    $d100 = convertToPersian('100');

    $panels = [
        ['icon' => 'settings_account_box', 'label' => 'اطلاعات فردی', 'hint' => 'در این بخش، کاربر می‌تواند مشخصات هویتی، اطلاعات تماس، رنگ‌های دلخواه، تاریخ تولد و تصویر پروفایل خود را ویرایش کند. نام و ایمیل از حساب کاربر می‌آیند و در این بخش فقط نمایش داده می‌شوند. برای حذف تصویر پروفایل تأیید لازم است؛ اگر تصویری نباشد، حروف نخست نام کاربر نمایش داده می‌شود.'],
        ['icon' => 'list_alt', 'label' => 'اطلاعات تکمیلی', 'hint' => 'کاربر پس از تکمیل «اطلاعات فردی» می‌تواند اطلاعات عمومی این بخش را ویرایش کند. فقط مدیر سامانه می‌تواند «واحد»، «بخش»، «عنوان نمایشی» و «ترتیب در چارت» را تغییر دهد. سه مورد اول بالای صفحهٔ کاربر دیده می‌شوند. «ترتیب در چارت» جای کاربر را در نمودار سازمانی تعیین می‌کند و در پروفایل نمایش داده نمی‌شود.'],
        ['icon' => 'workspace_premium', 'label' => 'استعدادها (مهارت‌ها)', 'hint' => 'کاربر می‌تواند از میان مهارت‌های سازمانی موجود انتخاب کند یا مهارت جدیدی پیشنهاد دهد. درخواست‌های جدید در صف بررسی مدیر قرار می‌گیرند (در انتظار تأیید). اگر رد شود، دلیل آن را می‌بیند و می‌تواند دوباره درخواست دهد. هر مهارت پس از تأیید، سطحی دریافت می‌کند: «تأییدشده» (دارای ۴ تأیید یا بیشتر)، «فعال» (استفاده در ' . $d90 . ' روز گذشته)، و در غیر این صورت «آماده مشارکت». کاربر می‌تواند آخرین استفاده از مهارت را ثبت کند، نمایش آن را در فهرست همکاران تغییر دهد و اعلام کند که برای راهنمایی آماده است. نشان «جدید» به‌طور موقت بر روی این زبانه نمایش داده می‌شود.'],
        ['icon' => 'psychology', 'label' => 'درباره من', 'hint' => 'این بخش شامل ۶ فیلد پیش‌فرض (بیوگرافی، فیلم، موسیقی، سرگرمی‌ها، غذا و ورزش) به همراه فیلدهای سفارشی است که توسط کاربر افزوده می‌شوند. خلاصه‌ای از این اطلاعات بالای پروفایل، زیر نام کاربر دیده می‌شود.'],
        ['icon' => 'cloud_upload', 'label' => 'مدارک و اسناد', 'hint' => 'شامل مدارک استاندارد (با حجم حداکثر ' . $d10 . ' مگابایت) و مدارک سفارشی (با حجم حداکثر ' . $d10 . ' مگابایت). پیش از ثبت نهایی، «صحت فایل» را برای هر مدرک تأیید کنید. پس از ثبت نهایی، کاربر نمی‌تواند فایل را تغییر دهد. وضعیت مدارک شامل سه حالتِ «بارگذاری‌نشده»، «در انتظار تأیید» و «تأییدشده» است و کاربر آن را از رنگ نوار باریک بالای هر کارت می‌بیند: خاکستری برای بارگذاری‌نشده، کهربایی برای در انتظار تأیید (فایل انتخاب شده ولی هنوز ثبت نهایی نشده) و آبی برای تأییدشده.'],
        ['icon' => 'vpn_key', 'label' => 'اطلاعات ورود', 'hint' => 'کاربر اطلاعات ورودی را که مدیر برایش ثبت کرده فقط می‌بیند و می‌تواند نام کاربری و رمز را کپی کند. برای یافتن هر مورد، نام سامانه یا نام کاربری را جست‌وجو کند. انتخاب یک مورد از جست‌وجوی سراسری، فهرست را روی همان مورد متمرکز می‌کند.'],
        ['icon' => 'apartment', 'label' => 'آنبوردینگ', 'hint' => 'در این زبانه، کاربر محتوای آشنایی با سازمان را می‌بیند. این محتوا مستقل از اطلاعات پروفایل است.'],
    ];
    $header = [
        ['icon' => 'person', 'label' => 'سمت نمایشی', 'hint' => 'اگر مدیر سامانه «عنوان نمایشی» را تعیین کند، بالای پروفایل به‌جای سمت سازمانی همان عنوان دیده می‌شود.'],
        ['icon' => 'waving_hand', 'label' => 'نام صمیمانه', 'hint' => 'اگر کارمند یا مدیر سامانه «نام صمیمانه» را در اطلاعات تکمیلی وارد کند، همان نام در پیام خوش‌آمدگویی صفحهٔ خانه دیده می‌شود. اگر کادر خالی باشد، نام کامل کاربر نمایش داده می‌شود.'],        ['icon' => 'domain', 'label' => 'واحد / بخش / مدت همکاری', 'hint' => 'بالای پروفایل، واحد و بخش ثبت‌شده دیده می‌شوند. مدت همکاری از تاریخ شروع کار حساب می‌شود. اگر این تاریخ ثبت نشده باشد، تاریخ ایجاد حساب ملاک است.'],
        ['icon' => 'schedule', 'label' => 'درصد تکمیل', 'hint' => 'سامانه درصد تکمیل پروفایل را بر اساس ' . $d11 . ' فیلد کلیدی (جنسیت، وضعیت تأهل، کدملی، مدرک تحصیلی، رشته، تاریخ تولد، شماره موبایل، نشانی، واحد سازمانی، وضعیت بیمه و تماس اضطراری) حساب می‌کند. اگر درصد تکمیل کمتر از ' . $d100 . ' درصد باشد، مقدار فعلی کنار «اطلاعات فردی» در منوی پروفایل با نشان قرمز دیده می‌شود.'],
        ['icon' => 'cake', 'label' => 'تولد و سالگرد کاری در پنل کاربر', 'hint' => 'تولد و سالگرد شروع همکاری در «مناسبت‌های امروز» در صفحهٔ وضعیت همکاران دیده می‌شوند. در پیام‌رسان، کنار نام همکار یک نشان می‌آید و این مناسبت در شمار «رویدادها» حساب می‌شود. مهمانان و افرادی که همکاری‌شان پایان یافته است در این فهرست نمی‌آیند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در صفحهٔ پروفایل خودش چه اطلاعاتی را می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        بخش‌های پروفایل از منوی «مدیریت حساب» باز می‌شوند. برای اطلاعات ورود، گزینهٔ «دسترسی و امنیت» را انتخاب کنید. «تنظیمات»، «پشتیبانی و تیکت‌ها»، «اعلان‌ها و یادآوری‌ها» و «آنبوردینگ» هم در همین منو هستند، اگر برای سازمان فعال باشند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">widgets</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">زبانه‌های پنل کاربری</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($panels as $p)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $p['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $p['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $p['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">auto_stories</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">سربرگ پروفایل و شاخص درصد تکمیل</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($header as $h)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $h['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $h['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $h['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                راهنمای سطح مهارت‌ها در بخش «مهارت‌ها» است. راهنمای نشانگر اعلان و راهنمای پروفایل کنار عنوان صفحه قرار دارند. در گوشی، آن‌ها را در منوی «ابزارهای بیشتر» (آیکون شبکهٔ کوچک) کنار عنوان پیدا کنید.
            </p>
        </div>
    </div>
</div>

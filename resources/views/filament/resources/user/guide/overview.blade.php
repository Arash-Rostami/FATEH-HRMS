@php
    $enums = [
        [
            'icon' => 'shield_person',
            'label' => 'نقش',
            'hint' => 'سه مقدار: «کاربر»، «مدیر»، «توسعه‌دهنده». فقط مدیر و توسعه‌دهنده می‌توانند وارد پنل مدیریت شوند؛ کاربر عادی به پنل دسترسی ندارد. نقشِ «توسعه‌دهنده» در فرم ساخت غیرفعال است و فقط تیم فنی می‌تواند آن را تعیین کند. ایمیل، رمز، نقش، وضعیت و نوعِ حساب توسعه‌دهنده، مدیرعامل و رئیس هیئت‌مدیره، و حذف این حساب‌ها، فقط توسط توسعه‌دهنده ممکن است؛ تلاش مدیر سامانه با پیام راهنما رد می‌شود. ویرایش حساب «توسعه‌دهنده» برای مدیر ممکن نیست و دکمهٔ ویرایش برایش نمایش داده نمی‌شود؛ فقط توسعه‌دهنده می‌تواند آن را ویرایش کند، و هر توسعه‌دهنده می‌تواند تغییرهای حساب خودش را ذخیره کند.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت',
            'hint' => 'فعال / غیرفعال / تعلیق‌شده. کاربر غیرفعال یا تعلیق‌شده دیگر نمی‌تواند وارد هیچ‌کدام از پنل‌ها شود (ورود تازه و نشستِ فعال هر دو مسدود می‌شوند)، از داشبورد و فهرست‌ها حذف می‌شود و نمی‌تواند منبع رزرو کند؛ سوابقش (پیام‌ها، گزارش‌ها، رزروها) دست‌نخورده می‌ماند.',
        ],
        [
            'icon' => 'badge',
            'label' => 'نوع',
            'hint' => 'کارمند / پیمانکار / کارآموز / مهمان / ویژه. نوعِ «مهمان» کاربر را از تخته وضعیت همکاران، فهرست‌ها، انتخاب‌گرها و اعلان‌های عمومی حذف می‌کند (ورود او و سوابقش دست‌نخورده می‌ماند؛ رزروهای آیندهٔ فعالش لغو می‌شود). نوع روی فیلترها و گزارش‌های منابع انسانی اثر دارد.',
        ],
        [
            'icon' => 'event_available',
            'label' => 'حضور',
            'hint' => 'فیلد جداگانه از وضعیت — بر فیلترهای حضور و غیاب و گزارش‌های سازمانی تأثیر می‌گذارد. در ستون جدول و صفحهٔ نمایش با نشانی به رنگ مخصوص خودش دیده می‌شود. وقتی کاربر «حالت تمرکز» را از پنل خودش فعال کرده باشد، یک آیکون ساعت کنار badge با راهنمای کنار نشان «متمرکز تا HH:MM» (یا «حالت تمرکز فعال» برای تمرکزِ بدون مدت) نمایش داده می‌شود — این فقط نمایشی است و از پنل مدیریت قابل ویرایش یا پاک‌سازی نیست. وضعیت‌های حالتی (مشغول، بی‌حوصله، عصبانی) اگر کاربر بیش از ۱۲ ساعت آفلاین بماند، هر شب ساعت ۴ خودکار به «در دفتر» برمی‌گردند؛ مرخصی، مأموریت، در دفتر و دورکار دست‌نخورده می‌مانند. وضعیت پیش‌فرضِ حساب جدید «در دفتر» است. توجه: این ستون فقط حالت/وضعیتِ انتخابیِ کاربر است، نه آنلاین‌بودن واقعی او — آن سیگنال جدا از همینجا، روی رنگ ستون «آخرین بازدید» دیده می‌شود.',
        ],
        [
            'icon' => 'schedule',
            'label' => 'آخرین بازدید',
            'hint' => 'برخلاف ستون «حضور» که فقط وضعیتِ انتخابیِ خودِ کاربر است، رنگ این ستون واقعاً محاسبه‌شده است: سبز یعنی کاربر هم‌اکنون آنلاین است (کمتر از ۱۰ دقیقه از آخرین فعالیتش گذشته؛ همین بازهٔ ۱۰ دقیقه‌ای در پنل کاربری، آمار داشبورد و نمودارهای منابع انسانی هم استفاده می‌شود)، خاکستری یعنی آفلاین. در آمار داشبورد دو عدد جدا هست: «کاربران آنلاین» (فقط بر اساس همین بازه) و «آنلاین و در دسترس» (آنلاین‌هایی که در مرخصی یا مأموریت نیستند) — این محاسبه مستقل از وضعیت «حضور» است و حتی اگر کاربر وضعیتش را روی «در دفتر» نگه داشته و خارج شده باشد، درست به‌روز می‌شود.',
        ],
    ];
    $json = [
        [
            'icon' => 'event_repeat',
            'label' => 'مجوزهای رزرو',
            'hint' => 'فهرستی از ردیف‌های «نوع منبع و فعال/غیرفعال»؛ نوع منبع از میان «همه» و همهٔ نوع‌های منبعِ تعریف‌شده انتخاب می‌شود. هر نوع منبع تازه به‌صورت خودکار با وضعیت خاموش در فرم همهٔ کاربران ظاهر می‌شود تا مدیر سامانه روشنش کند. فیلد اختیاری «سقف ماهانه» کنار هر نوع، سقف ماهانهٔ سیاست همان نوع را فقط برای این کاربر جایگزین می‌کند (بیشتر یا کمتر). ردیف «همه» هم یک «سقف ماهانهٔ پیش‌فرض» دارد که برای همهٔ نوع‌های بدون عدد (و نوع‌های تازه) اعمال می‌شود و فقط نوع‌هایی که عدد خودشان را دارند استثنا هستند؛ عدد خاکستری هر کادر خالی همین مقدار ارثی است. اولویت: عدد همان نوع، بعد «همه»، بعد سیاست. توجه: عدد «همه» سیاست‌های کم (مثل ملاقات) را هم بالا می‌برد. گزینهٔ «همه» یک کلید جامع است — روشن کردنش همهٔ مجوزها را یکجا فعال می‌کند و خاموش کردنِ هر گزینهٔ دیگر، «همه» را خودکار خاموش می‌کند.',
        ],
        [
            'icon' => 'edit_note',
            'label' => 'اطلاعات اضافه',
            'hint' => 'ردیف‌های «عنوان و مقدار» آزاد. هر عنوانی که اینجا وارد کنید به‌صورت خودکار در فیلترها و گروه‌بندی‌های تخته وضعیت همکاران ظاهر می‌شود — مگر اینکه با _ (زیرخط) شروع شود. جدا از تنظیمات شخصی کاربر نگه داشته می‌شود و آن‌ها را تغییر نمی‌دهد.',
        ],
        [
            'icon' => 'mark_email_read',
            'label' => 'ایمیل تأیید‌شده',
            'hint' => 'کلید کنار ایمیل در فرم؛ فقط برای ایمیلی روشن کنید که مطمئنید متعلق به همین کاربر است، چون ورود خودکار به سامانه‌های دیگر (از لانچ‌پد) و ساخت و استفاده از کلید دستیار فقط برای ایمیل تأییدشده ممکن است. هر تغییر ایمیل، تأیید را خودکار پاک می‌کند. «توسعه‌دهنده» و «مدیر» این کلید را می‌بینند و می‌توانند آن را تغییر دهند، حتی برای حساب خودشان؛ هر تغییر در گزارش‌های سامانه ثبت می‌شود.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">حساب ورود در «کاربران» و مشخصات پرسنلی در «پروفایل» مدیریت می‌شود</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر ردیف یک حساب کاربری است: نام، ایمیل، رمز عبور، نقش، وضعیت، نوع، حضور، مجوزهای رزرو و اطلاعات اضافه. اطلاعات پرسنلی (کد پرسنلی، واحد، سمت، تماس، تصویر) در «پروفایل» وصل‌شده ذخیره می‌شود و زیر صفحهٔ ویرایش هر کاربر، زبانهٔ «پروفایل» آن را نشان می‌دهد. این ماژول کاملاً مدیریتی است — پنل کاربری جداگانه‌ای برای مدیریت کاربران وجود ندارد؛ کاربران عادی حتی نمی‌توانند وارد پنل مدیریت شوند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">person</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">چهار فیلد کلیدیِ دسترسی</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($enums as $e)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $e['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $e['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $e['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                تصویرِ کاربر از پروفایل می‌آید — اگر تصویر پروفایل خالی باشد، حروف اول نام کاربر نمایش داده می‌شود.
            </p>
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">database</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">مجوزهای رزرو و اطلاعات اضافه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($json as $j)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $j['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $j['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $j['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                جستجوی سراسری پنل، کاربران را با «نام» یا «ایمیل» پیدا می‌کند و مستقیم به صفحهٔ ویرایش می‌رود.
            </p>
        </div>
    </div>
</div>
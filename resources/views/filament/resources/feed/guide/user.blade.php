@php
    $panels = [
        [
            'icon' => 'view_carousel',
            'label' => 'خط زمان افقی',
            'hint' => 'فیدها در یک خط زمان افقی نمایش داده می‌شوند. کارت فعال بزرگ‌تر می‌شود و نقطه‌ای روی خط زمان آن را نشان می‌دهد. با دکمه‌های چپ و راست بین فیدها جابه‌جا می‌شوید و کلید Esc کارت بازشده را کوچک می‌کند. برای فیدهای قدیمی‌تر، کاربر در انتهای خط زمان «نمایش بیشتر» را می‌زند.',
        ],
        [
            'icon' => 'calendar_month',
            'label' => 'فیلتر ماه',
            'hint' => 'با دکمهٔ تقویم، ماه مورد نظر را انتخاب کنید تا فقط فیدهای همان ماه دیده شوند. «همه ماه‌ها» فیلتر را برمی‌دارد.',
        ],
        [
            'icon' => 'ballot',
            'label' => 'رأی‌گیری نظرسنجی',
            'hint' => 'در حالت «تک‌انتخابی»، رأی جدید رأی قبلی را جایگزین می‌کند (کلیک روی همان گزینه رأی را پس می‌گیرد). در حالت «چندانتخابی»، هر گزینه جداگانه انتخاب یا لغو می‌شود. درصد فقط وقتی رأی ثبت شده باشد نمایش داده می‌شود و گزینهٔ انتخابی کاربر با علامت تیک نشان داده می‌شود. وقتی دستهٔ «نظرسنجی» باشد، بخش نظر و واکنش فقط در صورت فعال بودن در تنظیمات نظرسنجی ظاهر می‌شوند.',
        ],
        [
            'icon' => 'forum',
            'label' => 'نظرات زنجیره‌ای',
            'hint' => 'بخش نظرات در اولین باز کردن بارگذاری می‌شود (نه همهٔ فیدها). پاسخ‌ها زیر نظر مربوط دیده می‌شوند. هر کاربر فقط می‌تواند نظر خودش را تغییر دهد یا حذف کند. اگر نظری حذف شود، پاسخ‌هایش زیر نظر بالاتر در همان گفت‌وگو قرار می‌گیرند. میان‌بر: اینتر برای ارسال، Shift+اینتر برای خط جدید، **متن** برای پررنگ کردن.',
        ],
        [
            'icon' => 'add_reaction',
            'label' => 'واکنش با ایموجی',
            'hint' => 'هر کاربر فقط یک واکنش برای هر فید دارد: کلیک روی ایموجی جدید، واکنش قبلی را جایگزین می‌کند و کلیک روی همان ایموجی، آن را پس می‌گیرد. نوار ایموجی صفحه‌بندی است و با دکمهٔ کناری چرخیده می‌شود. نشان شمارش واکنش‌ها با عنوان «کسانی که واکنش دادند» نام کاربران را نمایش می‌دهد.',
        ],
        [
            'icon' => 'mark_chat_read',
            'label' => 'خوانده‌شده در ورود',
            'hint' => 'با باز کردن صفحهٔ فید، همهٔ فیدها برای کاربر به‌صورت خوانده‌شده علامت‌گذاری می‌شوند و نشان اعلان فید در منو پاک می‌شود. به همین دلیل نشان فید فقط فیدهای منتشرشده پس از آخرین بازدید را شمارش می‌کند.',
        ],
        [
            'icon' => 'open_in_full',
            'label' => 'بزرگ‌نمایی و گسترش متن',
            'hint' => 'دکمهٔ گوشه هر فید، کارت را تمام‌صفحه می‌کند. متن‌های طولانی‌تر از ۲۸۰ کاراکتر با گرادیان جمع می‌شوند و دکمهٔ «مشاهده بیشتر» متن کامل را باز می‌کند.',
        ],
        [
            'icon' => 'dashboard',
            'label' => 'نمای مجله',
            'hint' => 'کنار تایم‌لاین، دکمهٔ نمای مجله فیدها را به‌صورت کارت‌های فشردهٔ ستونی نشان می‌دهد؛ نوار رنگی بالای هر کارت دسته را می‌رساند و شمارشِ نظر/واکنش، نشانِ نظرسنجی و زمانِ نسبی در پایین کارت می‌آید. کلیک روی کارت، همان فید را در تایم‌لاین باز می‌کند. دکمه‌های چپ/راست فقط در تایم‌لاین ظاهر می‌شوند و انتخاب کاربر در نشست ذخیره می‌شود.',
        ],
        [
            'icon' => 'lock',
            'label' => 'دسترسی و فید مخفی',
            'hint' => 'کاربر فقط فیدهای فعال را که عمومی یا مخصوص واحد خودش‌اند می‌بیند؛ برچسب‌های دسته نیز فقط از همین فیدها ساخته می‌شوند. باز کردن لینک مستقیم یک فید مخفی یا خارج از دسترس بدون خطا به فهرست عادی برمی‌گردد و نظر، واکنش یا رأی روی آن ثبت نمی‌شود.',
        ],
    ];

    if (! tenantOff('feed:lottery')) {
        $panels[] = [
            'icon' => 'celebration',
            'label' => 'قرعه‌کشی نظرسنجی',
            'hint' => 'کاربر تا مهلت تعیین‌شده رأی می‌دهد و برندگان روی کارت همان فید دیده می‌شوند. دکمهٔ «برگزاری قرعه‌کشی» فقط برای مجریان و پس از مهلت است.',
        ];
    }

    if (feedAiOn()) {
        $panels[] = [
            'icon' => 'auto_awesome',
            'label' => 'پیشنهاد هوشمند',
            'hint' => 'کاربر می‌تواند با دکمهٔ ✨ برای نظر یا پاسخ پیشنهاد متن بگیرد. ارسال با خود اوست و سهمیهٔ روزانه دارد. متن خبر و نظر به سرویس هوش مصنوعی فرستاده می‌شود.',
        ];
    }
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">visibility</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کاربر در زبانهٔ اخبار چه می‌بیند؟</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        فیدها در پنل کاربری به‌صورت یک خط زمان افقی نمایش داده می‌شوند — کاربر می‌خواند، نظر می‌دهد، واکنش نشان می‌دهد و در نظرسنجی رأی می‌دهد. وقتی کاربری از رفتن فید یا نظرسنجی شکایت می‌کند، این زبانه مرجعِ شما برای فهمیدنِ آنچه در صفحهٔ خودش می‌بیند است.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">widgets</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">قابلیت‌های پنل کاربر</p>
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
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                فهرست عادی ۳ فید ۳ فید بارگذاری می‌شود؛ با جستجو یا انتخاب دسته، نتیجه‌ها ۳۰تایی می‌آیند و با «نمایش بیشتر» ادامه می‌یابند. فیلتر ماه فقط روی فیدهای بارگذاری‌شده کار می‌کند.
            </p>
        </div>
    </div>
</div>
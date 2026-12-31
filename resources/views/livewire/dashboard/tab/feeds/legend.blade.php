@php
    $pills = [
        ['id' => 'timeline', 'icon' => 'view_carousel', 'label' => 'نمای خط زمانی'],
        ['id' => 'poll', 'icon' => 'ballot', 'label' => 'نظرسنجی'],
        ['id' => 'comments', 'icon' => 'forum', 'label' => 'نظرات'],
        ['id' => 'access', 'icon' => 'lock', 'label' => 'دسترسی'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $timeline = [
        ['icon' => 'open_in_full', 'color' => 'primary', 'label' => 'کارت فعال بزرگ‌تر', 'text' => 'در رایانه، خبر انتخاب‌شده بزرگ‌تر نمایش داده می‌شود و نقطهٔ آن روی خط زمان پررنگ است. تاریخ انتشار زیر هر نقطه دیده می‌شود؛ برای دیدن دستهٔ خبر، نشانگر را روی کارت نگه دارید. با دکمه‌های چپ و راست بین خبرها جابه‌جا شوید و با Esc کارت را به اندازهٔ عادی برگردانید. در موبایل، کارت‌ها هم‌اندازه‌اند و ارتفاع آن‌ها با متن تنظیم می‌شود.'],
        ['icon' => 'add_circle', 'color' => 'secondary', 'label' => 'خبرهای قدیمی‌تر', 'text' => 'برای دیدن خبرهای قدیمی‌تر، در انتهای فهرست «نمایش بیشتر» را بزنید. در جست‌وجو یا انتخاب دسته هم نتیجه‌ها صفحه‌بندی می‌شوند و با همان دکمه ادامه می‌یابند.'],
        ['icon' => 'expand_more', 'color' => 'tertiary', 'label' => 'گسترش متن', 'text' => 'متن طولانی‌تر از ۲۸۰ کاراکتر با گرادیان جمع می‌شود؛ «مشاهده بیشتر» متن کامل را باز می‌کند. دکمهٔ گوشه کارت (فقط دسکتاپ)، فید را تمام‌صفحه می‌کند.'],
        ['icon' => 'mark_chat_read', 'color' => 'primary', 'label' => 'خوانده‌شده در ورود', 'text' => 'با باز کردن صفحهٔ فید، همهٔ فیدها خوانده‌شده علامت‌گذاری می‌شوند و نشان اعلان منو پاک می‌شود. نشان فقط فیدهای منتشرشده پس از آخرین بازدید را می‌شمارد.'],
        ['icon' => 'calendar_month', 'color' => 'secondary', 'label' => 'فیلتر ماه', 'text' => 'برای دیدن خبرهای یک ماه، ماه انتشار را انتخاب کنید. «همه ماه‌ها» فیلتر تاریخ را برمی‌دارد. در گوشی، منوی «ابزارهای بیشتر» (آیکون شبکهٔ کوچک) کنار عنوان را باز کنید و با پیکان‌ها ماه را عوض کنید.'],
        ['icon' => 'dashboard', 'color' => 'tertiary', 'label' => 'نمای مجله', 'text' => 'با دکمهٔ «نمای مجله» در نوار بالا، خبرها به‌صورت کارت‌های ستونی نمایش داده می‌شوند. نوار رنگی هر کارت، دستهٔ خبر را مشخص می‌کند و تعداد نظرها و واکنش‌ها، نشان نظرسنجی و زمان آخرین ویرایش با پیشوند «به‌روزرسانی:» (و اگر ویرایش نشده، زمان انتشار) در پایین آن دیده می‌شود؛ همین زمان در سربرگ کارت هم نمایش داده می‌شود. برای بازکردن خبر روی کارت بزنید. دکمه‌های چپ و راست فقط در نمای خط زمان در دسترس‌اند.'],
    ];

    $poll = [
        ['icon' => 'check_circle', 'color' => 'primary', 'label' => 'تک‌انتخابی: رأی جایگزین', 'text' => 'در حالت تک‌انتخابی، رأی جدید رأی قبلی را جایگزین می‌کند. کلیک روی همان گزینهٔ قبلی، رأی را پس می‌گیرد.'],
        ['icon' => 'add_circle', 'color' => 'secondary', 'label' => 'نظرسنجی چندانتخابی', 'text' => 'می‌توانید چند گزینه را هم‌زمان انتخاب کنید. با انتخاب دوبارهٔ هر گزینه، فقط همان گزینه لغو می‌شود. این نوع نظرسنجی با نشان «چندانتخابی» مشخص است.'],
        ['icon' => 'how_to_vote', 'color' => 'tertiary', 'label' => 'درصد و رأی من', 'text' => 'درصد آرا پس از ثبت رأی نمایش داده می‌شود. گزینهٔ انتخابی شما با علامت تأیید مشخص می‌شود و پیام «ثبت شد» را می‌بینید.'],
        ['icon' => 'visibility_off', 'color' => 'secondary', 'label' => 'نظرسنجی با نتایج پنهان', 'text' => 'در برخی نظرسنجی‌ها نتیجه برای همه پنهان می‌ماند: پیام «نتایج این نظرسنجی پنهان است» یا «نتایج پس از مهلت تعیین‌شده نمایش داده می‌شود» را می‌بینید. با پایان مهلت، نتیجه در نمایش بعدی صفحه برای همه دیده می‌شود؛ تا آن زمان رأی شما ثبت می‌شود ولی نتیجه دیده نمی‌شود.'],
        ['icon' => 'forum', 'color' => 'error', 'label' => 'نظر و واکنش نظرسنجی', 'text' => 'وقتی دسته فید «نظرسنجی» باشد، بخش نظر و واکنش فقط در صورتی ظاهر می‌شود که در تنظیمات نظرسنجی فعال باشند — در غیر این صورت فقط گزینه‌های رأی نمایش داده می‌شوند.'],
    ];

    if (!tenantOff('feed:lottery')) {
        $poll[] = ['icon' => 'celebration', 'color' => 'primary', 'label' => 'قرعه‌کشی نظرسنجی', 'text' => 'برخی نظرسنجی‌ها قرعه‌کشی دارند. رأی خود را پیش از مهلت ثبت کنید؛ پس از آن رأی پذیرفته نمی‌شود. برندگان روی کارت خبر نمایش داده می‌شوند و اگر قرعه‌کشی تا پایان روز مهلت برگزار نشود، نشان «به تأخیر افتاده» دیده می‌شود. دکمهٔ «برگزاری قرعه‌کشی» فقط برای مجریان است: با ترکاندن هر بادکنک یک برنده مشخص می‌شود و برندهٔ غایب را می‌توان کنار گذاشت.'];
    }

    $comments = [
        ['icon' => 'forum', 'color' => 'primary', 'label' => 'بارگذاری در اولین باز کردن', 'text' => 'بخش نظرات در اولین کلیک روی «نظرات» بارگذاری می‌شود، نه برای همهٔ فیدها. پس از باز کردن، نظرات و پاسخ‌ها آماده‌اند.'],
        ['icon' => 'subdirectory_arrow_left', 'color' => 'tertiary', 'label' => 'دیدن پاسخ‌های هر نظر', 'text' => 'روی تعداد پاسخ‌ها بزنید تا پاسخ‌های همان نظر باز شوند. برای نوشتن، «پاسخ» را بزنید. پس از ارسال، پاسخ تازه زیر همان نظر دیده می‌شود.'],
        ['icon' => 'edit', 'color' => 'secondary', 'label' => 'ویرایش و حذف فقط نظرات خودتان', 'text' => 'می‌توانید نظر خودتان را ویرایش یا حذف کنید. هنگام ویرایش، Ctrl+Enter تغییرات را ذخیره می‌کند و Esc ویرایش را می‌بندد. در رایانه، نشانگر را روی نظر ببرید تا دکمه‌ها دیده شوند. اگر نظری حذف شود، پاسخ‌های آن باقی می‌مانند.'],
        ['icon' => 'edit_note', 'color' => 'primary', 'label' => 'میان‌برهای نوشتن', 'text' => 'Enter نظر را می‌فرستد و Shift+Enter به خط بعد می‌رود. برای پررنگ کردن متن یا گذاشتن شکلک، از دکمه‌های کنار کادر استفاده کنید. Esc کادر پاسخ یا نمای تمام‌صفحه را می‌بندد. برای دیدن تاریخ کامل، نشانگر را روی زمان نظر نگه دارید.'],
    ];

    if (feedAiOn()) {
        $comments[] = ['icon' => 'auto_awesome', 'color' => 'ai', 'label' => 'پیشنهاد هوشمند', 'text' => 'برای متن پیشنهادی، دکمهٔ هوشمند (✨) را گوشهٔ کادر نظر یا کنار نظر همکار بزنید. کادر باید خالی باشد. پیشنهاد را بخوانید و خودتان آن را ارسال کنید. متن خبر و نظری که به آن پاسخ می‌دهید به سرویس هوش مصنوعی فرستاده می‌شود. برای مطالب محرمانه از این امکان استفاده نکنید. روزانه ' . convertToPersian(max(0, (int) config('ai.feed.daily_cap'))) . ' بار می‌توانید پیشنهاد بگیرید. «سهمیهٔ پیشنهاد امروز» بالای کادر نظر نمایش داده می‌شود.'];
    }

    $access = [
        ['icon' => 'public', 'color' => 'primary', 'label' => 'عمومی', 'text' => 'فیدی که واحد مخاطب ندارد برای همهٔ همکاران قابل دید است.'],
        ['icon' => 'lock', 'color' => 'tertiary', 'label' => 'مخصوص واحد', 'text' => 'فیدِ محدود فقط برای همکاران واحدهای انتخاب‌شده دیده می‌شود و اعلان آن هم فقط به همان‌ها می‌رسد؛ فیلترهای دسته‌بندی نیز فقط از فیدهای قابل دید شما ساخته می‌شوند.'],
        ['icon' => 'visibility_off', 'color' => 'secondary', 'label' => 'خبر غیرفعال', 'text' => 'مدیر می‌تواند خبر را غیرفعال کند. خبر از دسترس کاربران خارج می‌شود و نظرها و واکنش‌های آن در سامانه می‌مانند.'],
    ];

    $notes = [
        'برای واکنش به خبر، «افزودن واکنش» را بزنید و یک شکلک انتخاب کنید. انتخاب شکلک دیگر، واکنش قبلی را عوض می‌کند. برای پس گرفتن واکنش، همان شکلک را دوباره بزنید.',
        'واکنش‌ها زیر هر خبر دیده می‌شوند. در رایانه، نشانگر را روی شکلک نگه دارید تا ببینید چه کسانی آن واکنش را داده‌اند. با زدن شکلک می‌توانید همان واکنش را اضافه کنید یا پس بگیرید.',
        'برای برگشتن به فهرست کامل خبرها، جست‌وجو را پاک کنید و «حذف فیلترها» را بزنید.',
        'فیدهای دستهٔ «نظرسنجی» بدون بخش نظر/واکنش جداگانه هستند مگر آنکه تنظیمات نظرسنجی آن‌ها را فعال کرده باشد.',
    ];
@endphp

<div x-data="{ tab: 'timeline' }">
    <div class="flex p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($pills as $pill)
            <button
                type="button"
                @click="tab = '{{ $pill['id'] }}'"
                :class="tab === '{{ $pill['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 min-w-0 flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 px-1 sm:px-3 py-2 rounded-xl text-[11px] sm:text-[13px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[18px] sm:text-[17px]">{{ $pill['icon'] }}</span>
                <span class="leading-tight text-center">{{ $pill['label'] }}</span>
            </button>
        @endforeach
    </div>

    @foreach(['timeline' => $timeline, 'poll' => $poll, 'comments' => $comments, 'access' => $access] as $tabId => $rows)
        <div x-show="tab === '{{ $tabId }}'" x-cloak class="space-y-3">
            @foreach($rows as $s)
                @php
                    $chipClasses = match ($s['color']) {
                        'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                        'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                        'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                        'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                        'ai' => 'bg-[var(--ai-bg)] text-[var(--ai-text)]',
                    };
                @endphp
                <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                        <span class="material-symbols-rounded text-[16px]">{{ $s['icon'] }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $s['label'] }}</p>
                        <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $s['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach

    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @foreach($notes as $note)
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $note }}</p>
            </div>
        @endforeach
    </div>
</div>

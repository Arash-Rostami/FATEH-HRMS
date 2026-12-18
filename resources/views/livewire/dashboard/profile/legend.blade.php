@use('App\Services\McpService')
@use('App\Livewire\Dashboard\Profile\Presentation\AgentTokenPresenter')
@php
    $mcpOn = !tenantOff('mcp');
    $mcpPresenter = $mcpOn ? new AgentTokenPresenter : null;
    $mcpModules = collect($mcpOn ? $mcpPresenter->moduleOptions() : []);
    $mcpAbilities = $mcpOn ? McpService::abilities() : [];
    $mcpReading = $mcpOn ? $mcpPresenter->readSummary() : '';
    $mcpSearch = $mcpModules->pluck('key')->intersect(['contact', 'channel'])->isNotEmpty();
    $mcpWrite = $mcpOn ? $mcpPresenter->writeSummary() : '';
    $mcpAny = $mcpModules->isNotEmpty();
    $mcpOffered = $mcpModules->pluck('key');
    $mcpCanWrite = $mcpModules->contains('writable', true);
    $mcpReadOnlyTag = $mcpCanWrite && $mcpModules->contains('writable', false);
    $d10 = convertToPersian((string) intdiv((int) config('uploads.document'), 1024));
    $d11 = convertToPersian('11');
    $d90 = convertToPersian('90');
    $d100 = convertToPersian('100');

    $tabs = [
        ['id' => 'profile', 'icon' => 'settings_account_box', 'label' => 'پروفایل'],
        ['id' => 'skills', 'icon' => 'workspace_premium', 'label' => 'استعدادها'],
        ['id' => 'docs', 'icon' => 'cloud_upload', 'label' => 'مدارک و اسناد'],
        ['id' => 'credentials', 'icon' => 'vpn_key', 'label' => 'دسترسی و امنیت'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $profileRows = [
        ['icon' => 'schedule', 'color' => 'primary', 'label' => 'درصد تکمیل فقط از ' . $d11 . ' فیلد', 'text' => 'درصد تکمیل در هدر، فقط از این فیلدها محاسبه می‌شود: جنسیت، وضعیت تأهل، شماره ملی، مدرک، رشته، تولد، موبایل، آدرس، واحد، بیمه و تماس اضطراری. بقیهٔ فیلدها (مثل رنگ‌های موردعلاقه یا درباره من) روی درصد اثر ندارند. وقتی درصد کمتر از ' . $d100 . ' است، آیکون ⓘ کنار «تکمیل پروفایل» با کلیک یا نگه‌داشتن اشاره‌گر، فهرست دقیق همین فیلدهای ناقص را نشان می‌دهد.'],
        ['icon' => 'person', 'color' => 'tertiary', 'label' => 'عنوان نمایشی', 'text' => 'عنوان نمایشی را مدیر سامانه تعیین می‌کند. اگر برای شما ثبت شده باشد، بالای صفحه به‌جای سمت سازمانی دیده می‌شود. این عنوان از این صفحه قابل ویرایش نیست.'],
        ['icon' => 'waving_hand', 'color' => 'primary', 'label' => 'نام صمیمانه در سلام صفحهٔ اصلی', 'text' => 'اگر در «اطلاعات تکمیلی» فیلد «نام صمیمانه» را پر کنید، صفحهٔ اصلی (خانه) با همان نام به شما سلام می‌کند؛ در غیر این صورت نام کامل شما نشان داده می‌شود.'],
        ['icon' => 'domain', 'color' => 'secondary', 'label' => 'واحد و بخش سازمانی', 'text' => 'مدیر سامانه «واحد» و «بخش» شما را تعیین می‌کند. این اطلاعات بالای صفحه دیده می‌شوند و از زبانهٔ اطلاعات تکمیلی قابل ویرایش نیستند.'],
        ...(tenantOff('service-badges') ? [] : [['icon' => 'sunny', 'color' => 'gold', 'label' => 'نشان‌های سابقهٔ همکاری', 'text' => 'بالای پروفایل، نشان‌های سابقهٔ همکاری را می‌بینید. هر ستاره یک سال، هر ماه پنج سال و هر خورشید ده سال را نشان می‌دهد. عدد سال‌ها با نگه‌داشتن نشانگر روی نشان‌ها دیده می‌شود.']]),
        ['icon' => 'schedule', 'color' => 'error', 'label' => 'نشان قرمز زبانهٔ اطلاعات', 'text' => 'وقتی درصد تکمیل زیر ' . $d100 . ' است، یک نشان قرمز روی زبانهٔ «اطلاعات فردی» در نوار کناری ظاهر می‌شود؛ با تکمیلِ فیلدهای همان ' . $d11 . ' گانه، نشان از بین می‌رود.'],
    ];

    $skillRows = [
        ['icon' => 'verified_user', 'color' => 'primary', 'label' => 'تعیین سطح مهارت', 'text' => 'سطح مهارت خودکار تعیین می‌شود: با ' . convertToPersian('4') . ' تأیید یا بیشتر، «تأییدشده»؛ با ثبت استفاده در ' . $d90 . ' روز اخیر، «فعال»؛ و در غیر این صورت، «آماده مشارکت».'],
        ['icon' => 'update', 'color' => 'tertiary', 'label' => 'ثبت استفادهٔ اخیر', 'text' => 'با دکمهٔ «استفاده اخیر»، تاریخ امروز به‌عنوان آخرین استفاده ثبت می‌شود. می‌توانید تا ۲۵۵ کاراکتر دربارهٔ زمینهٔ استفاده بنویسید. این اطلاعات در تعیین سطح مهارت و نمایش آن در فهرست همکاران به کار می‌رود.'],
        ['icon' => 'visibility_off', 'color' => 'secondary', 'label' => 'خصوصی/عمومی', 'text' => 'با دکمهٔ چشم، نمایش مهارت را در فهرست همکاران خاموش کنید. مهارت در پروفایل خودتان می‌ماند.'],
        ['icon' => 'school', 'color' => 'tertiary', 'label' => 'آماده راهنمایی', 'text' => 'اگر مایلید دربارهٔ مهارتی به همکاران کمک کنید، «آمادگی راهنمایی» را برای همان مهارت روشن کنید.'],
        ['icon' => 'hourglass_top', 'color' => 'gold', 'label' => 'تأیید درخواست مهارت', 'text' => 'مهارت انتخاب‌شده یا پیشنهادی شما ابتدا در انتظار تأیید مدیر سامانه قرار می‌گیرد و پس از تأیید در فهرست همکاران نمایش داده می‌شود. در صورت رد، دلیل آن را می‌بینید و می‌توانید «درخواست مجدد» ثبت کنید.'],
    ];

    $docRows = [
        ['icon' => 'cloud_upload', 'color' => 'primary', 'label' => 'اندازهٔ فایل', 'text' => 'مدارک استاندارد و مدارک سفارشی هر دو حداکثر ' . $d10 . ' مگابایت (PDF/JPG/PNG/WebP). فایل بزرگتر از سقف، در مرورگر رد می‌شود.'],
        ['icon' => 'verified_user', 'color' => 'tertiary', 'label' => 'تأیید نهایی قبل از ثبت', 'text' => 'هر فایل بعد از انتخاب، با یک تأییدیهٔ «صحت فایل» ثبت نهایی می‌شود. اگر تأییدیه را ببندید یا فایل ردشود، انتخاب پاک می‌شود و دوباره انتخاب می‌کنید. پس از ثبت نهایی، ویرایش یا حذفِ مدرک از طرف کاربر ممکن نیست.'],
        ['icon' => 'check_circle', 'color' => 'primary', 'label' => 'سه وضعیت مدرک', 'text' => 'نوار باریک بالای هر کارت وضعیت مدرک را نشان می‌دهد: خاکستری یعنی «بارگذاری‌نشده» (فایلی انتخاب نکرده‌اید)، کهربایی یعنی «در انتظار تأیید» (فایل انتخاب شده و هنوز ثبت نهایی نشده است؛ آن را بررسی و تأیید کنید) و آبی یعنی «تأییدشده» (ثبت نهایی شده و می‌توانید فایل را دوباره باز کنید). نوار هنگام قرار گرفتن اشاره‌گر روی کارت‌های خاکستری و تأییدشده پررنگ می‌شود، ولی روی کارت کهربایی ثابت می‌ماند تا رنگ وضعیت پنهان نشود.'],
        ['icon' => 'vpn_key', 'color' => 'secondary', 'label' => 'حالت تمرکز در دسترسی‌ها', 'text' => 'اگر از جست‌وجوی سراسری وارد شوید، فقط سامانهٔ انتخاب‌شده را می‌بینید. با تغییر جست‌وجو، فهرست دوباره بر اساس عبارت شما نمایش داده می‌شود.'],
    ];

    $credentialRows = [
        ['icon' => 'lock', 'color' => 'error', 'label' => 'مشاهدهٔ اطلاعات ورود', 'text' => 'مدیر سامانه اطلاعات ورود این بخش را برای شما ثبت می‌کند. می‌توانید نام کاربری و رمز را ببینید یا کپی کنید و پیوند سامانه را باز کنید. افزودن، ویرایش یا حذف این اطلاعات در اختیار شما نیست.'],
        ['icon' => 'visibility', 'color' => 'primary', 'label' => 'حفاظت از رمزها', 'text' => 'با دکمهٔ چشم، رمز را ببینید یا دوباره پنهان کنید. برای کپی رمز، دکمهٔ کپی را بزنید. پیش از ترک رایانه، رمز را پنهان کنید و صفحه را ببندید.'],
        ['icon' => 'search', 'color' => 'tertiary', 'label' => 'جستجوی دسترسی‌ها', 'text' => 'نام سامانه یا نام کاربری را جستجو کنید. با شروع جستجو، نمایش تک‌مورد لغو می‌شود و موارد مطابق عبارت شما نمایش داده می‌شوند.'],
        ['icon' => 'content_copy', 'color' => 'secondary', 'label' => 'کپی با یک کلیک + یادداشت کوتاه', 'text' => 'نام کاربری و رمز هرکدام دکمهٔ کپی دارند. یادداشتِ سامانه، اگر باشد، تا ' . convertToPersian('80') . ' کاراکتر نمایش داده می‌شود.'],
        ['icon' => 'password', 'color' => 'primary', 'label' => 'تغییر رمز عبور شما', 'text' => 'برای تغییر رمز حساب خود، بخش «تغییر رمز عبور» را باز کنید. رمز فعلی را وارد کنید و رمز جدید را دو بار بنویسید. این کار رمز سامانه‌های دیگر را تغییر نمی‌دهد.'],
        ['icon' => 'key_vertical', 'color' => 'tertiary', 'label' => 'کد امضای سری', 'text' => 'در همین زبانه، بخش «کد امضای سری» به‌صورت جمع‌شده قرار دارد. این کد هنگام امضای نامه‌های الکترونیکی در بخش مکاتبات از شما پرسیده می‌شود؛ کد برای هیچ‌کس — حتی ادمین — نمایش داده نمی‌شود. تعیین کد با رمز ورود شما تأیید می‌شود؛ کد نمی‌تواند همان رمز ورودتان باشد و بعد از چند تلاش ناموفق، تا مدتی اجازهٔ تلاش مجدد ندارید (برای هر دو حالت پیام یکسانی می‌بینید). حذف کد فقط با تأییدیه انجام می‌شود و رمز نمی‌خواهد؛ تا تعیین کد تازه، کسی نمی‌تواند به‌جای شما امضا کند. اگر ماژول مکاتبات برای شرکت شما فعال نباشد، این بخش نمایش داده نمی‌شود.'],
        ...(tenantOff('mcp') || !$mcpAny ? [] : [
            ['icon' => 'key_vertical', 'color' => 'primary', 'label' => 'اتصال در سه گام', 'text' => 'در زبانهٔ «دستیار» یک کلید دسترسی بسازید و آن را کپی کنید. در «تنظیمات اتصال»، نمونهٔ برنامهٔ دستیار را ببینید و اتصال را با یکی از درخواست‌های راهنما امتحان کنید.'],
            ['icon' => 'forum', 'color' => 'tertiary', 'label' => 'دستیار چه کارهایی می‌تواند انجام دهد؟', 'text' => 'با «فقط خواندن»، دستیار می‌تواند ' . $mcpReading . ($mcpSearch ? ' را بخواند و گفت‌وگوهایتان را جست‌وجو کند' : ' را بخواند') . '.' . ($mcpWrite !== '' ? ' با «خواندن و نوشتن»، می‌تواند ' . $mcpWrite . '.' : '') . ($mcpOffered->contains('channel') && in_array('channel:write', $mcpAbilities) ? ' در گروهی که اجازهٔ نوشتن ندارید، دستیار هم نمی‌تواند بنویسد.' : '') . ($mcpModules->count() > 1 ? ' هنگام ساخت کلید، در «بخش‌های مجاز» تیک بزنید که دستیار به کدام بخش‌ها دسترسی داشته باشد.' : '') . ' ساخت و استفاده از کلید فقط برای حسابی ممکن است که ایمیلش توسط مدیر سامانه تأیید شده باشد؛ با تغییر ایمیل، تأیید برداشته می‌شود و کلیدها تا تأیید دوباره کار نمی‌کنند.' . ($mcpReadOnlyTag ? ' بخش‌هایی با برچسب «فقط خواندن» هیچ‌وقت امکان نوشتن ندارند و با انتخاب «خواندن و نوشتن» غیرفعال می‌شوند؛ برای آن‌ها کلید «فقط خواندن» بسازید.' : '')],
            ['icon' => 'smart_toy','color' => 'secondary', 'label' => 'وضعیت کلید و قطع دسترسی', 'text' => '«استفاده شده» یعنی دست‌کم یک درخواست با این کلید ثبت شده است. زمان آخرین استفاده و هشدار پایان اعتبار در فهرست کلیدها دیده می‌شوند. برای قطع دسترسی همهٔ برنامه‌های متصل، «لغو همهٔ کلیدها» را بزنید.'],
            ['icon' => 'verified_user', 'color' => 'error', 'label' => 'محافظت از کلید دسترسی', 'text' => 'با «فقط خواندن» شروع کنید و کلید را برای کسی نفرستید. اگر کلید در اختیار فرد دیگری قرار گرفت، آن را لغو کنید.' . ($mcpCanWrite ? ' اگر به دستیار اجازهٔ نوشتن دادید، پیش‌نویس‌ها و تغییرهایی را که پیشنهاد می‌کند بررسی کنید.' : '')],
        ]),
    ];


    $notes = [
        'در «اطلاعات فردی»، موارد ستاره‌دار مراحل ۲ و ۳ را تکمیل کنید و «ذخیره» را بزنید تا عکس هم ذخیره شود. اگر اطلاعاتی جا مانده باشد، صفحه به اولین مورد می‌رود و تعداد موارد نیازمند بررسی را کنار هر مرحله نشان می‌دهد. می‌توانید دوباره ذخیره کنید و نیازی به انتخاب دوبارهٔ عکس نیست.',
        'مهارت‌ها روی حسابِ کاربرِ شما ذخیره می‌شوند، نه روی پروفایل — از زبانهٔ استعدادها فقط می‌توانید وضعیت خصوصی/عمومی، آمادگی راهنمایی و استفادهٔ اخیر را تغییر دهید؛ امکان حذف مهارت از همین‌جا وجود ندارد.',
        'ذخیرهٔ «اطلاعات تکمیلی» و «مدارک» نیازمند این است که ابتدا «اطلاعات فردی» تکمیل و ذخیره شده باشد؛ در غیر این صورت یک پیام خطا نمایش داده می‌شود.',
        'نشان «جدید» روی زبانهٔ استعدادها موقتی است و پس از پایان بازهٔ معرفی از بین می‌رود.',
        'در «پشتیبانی و تیکت‌ها» درخواست‌ها و بازخوردهای قبلی خود را می‌بینید. برای پیگیری یک تیکت، «باز کردن تیکت» را بزنید. برای ثبت درخواست تازه، «پشتیبانی و بازخورد» را از منو باز کنید.',
        'در «اعلان‌ها و یادآوری‌ها» اعلان‌های خوانده‌شده و نخوانده و فهرست یادآوری‌ها دیده می‌شوند. برای ساخت یادآوری تازه، زنگ یادآوری بالای صفحه را باز کنید.',
        'در «تنظیمات ← اعلان‌ها»، اعلان‌های این دستگاه را روشن کنید یا یک اعلان آزمایشی بفرستید. صدای گفتگوها و اعلان پروژه‌ها را هم از همین بخش تنظیم کنید. «لغو سکوت همه» صداها را دوباره روشن می‌کند.',
        'در بخش «گفتگو» از تنظیمات، اندازهٔ دکمه‌ها و نوشتهٔ پیام‌ها، فونت پیام‌ها، طرح پس‌زمینه و وضعیت اولیهٔ نوار کناری را تنظیم کنید. برای تغییر منو، زبان ساعت یا انیمیشن فرم‌ها و پیام‌ها (کلاسیک، عنبیه، مورب، کرکره) و انیمیشن راهنما، منو و جستجو (کلاسیک، گشایش، راه بده، زوم و جهش)، از بخش «ظاهر» وارد «منو و چیدمان» شوید. با کلید «غیرفعال کردن انیمیشن همهٔ پنجره‌ها»، هر دو انیمیشن خاموش می‌شود و همهٔ پنجره‌ها فقط با یک محو شدن ساده باز و بسته می‌شوند. در گوشی و تبلت، دکمهٔ منو همهٔ بخش‌ها را نشان می‌دهد. در «حالت خلوت»، نوار بالا فقط دکمه‌های منو، خانه، صفحهٔ قبل و دسترسی سریع و سابقه را دارد. وقتی «حالت تمرکز» روشن است، این نوار کم‌رنگ می‌شود، نشان «تمرکز» با زمان پایان دیده می‌شود و دکمهٔ پایان تمرکز کنار سابقه می‌آید؛ برای روشن کردن دوباره، از منو (در گوشی، بالای صفحهٔ منو) استفاده کنید.',
        'در «تنظیمات ← نصب برنامه»، برنامه را روی دستگاه نصب کنید. دستگاه‌های سازگار مجموع پیام‌های خوانده‌نشدهٔ گفتگوهای تازه را روی نماد برنامه نشان می‌دهند؛ با باز کردن برنامه صفر می‌شود. اگر گزینهٔ نصب در ویندوز در دسترس نیست، از «میان‌بر ویندوز» استفاده کنید.',
        'بیشتر تنظیمات در همین مرورگر ذخیره می‌شوند. همکاران می‌توانند وضعیت «حالت تمرکز» شما را ببینند. وقتی تمرکز روشن است، بالای پروفایل زمان پایان و دکمهٔ «پایان» هست؛ با آن، وضعیت قبلی‌تان برمی‌گردد. در فهرست فیلدهای ناقص، هر موردی که از همین صفحه پر می‌شود با کلیک به همان ورودی می‌رود. نوار درصد هم به اولین همان مورد می‌رود. «واحد» را مدیر سامانه تعیین می‌کند و از اینجا باز نمی‌شود.',
        'برای برگشت به تنظیمات اولیه، از «بازنشانی تنظیمات این مرورگر» استفاده کنید. برنامه پس از تأیید دوباره بارگذاری می‌شود.',
        'نشان پایینِ سمت راست تصویر، وضعیت انتخابی همکار را نشان می‌دهد، مثل «در دفتر» یا «دورکار». نقطهٔ بالای سمت چپ خودکار به‌روز می‌شود. نقطهٔ پر یعنی همکار اخیراً در سامانه فعال بوده است. پس از خروج یا چند دقیقه بدون فعالیت، نقطه توخالی می‌شود.',
    ];

    $chipClasses = fn(string $color): string => match ($color) {
        'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
        'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
        'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
        'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        'gold' => 'bg-[var(--tool-gold-bg)] text-[var(--tool-gold-color)]',
    };
@endphp

<div x-data="{ tab: 'profile' }">
    <div class="flex p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($tabs as $tab)
            <button
                type="button"
                @click="tab = '{{ $tab['id'] }}'"
                :class="tab === '{{ $tab['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 py-2 rounded-xl text-[11px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[18px]">{{ $tab['icon'] }}</span>
                <span class="leading-tight text-center">{{ $tab['label'] }}</span>
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'profile'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">نکاتِ غیربدیهی دربارهٔ هدر و زبانهٔ اطلاعات فردی.</p>
        @foreach($profileRows as $row)
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'skills'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">سطح هر مهارت خودکار تعیین می‌شود؛ شما فقط استفاده و حریم خصوصی را کنترل می‌کنید.</p>
        @foreach($skillRows as $row)
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'docs'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">پیش از ثبت نهایی، مدارک را بررسی کنید. در «دسترسی و امنیت»، می‌توانید اطلاعات ورود سامانه‌هایی را ببینید که مدیر برایتان ثبت کرده است.</p>
        @foreach($docRows as $row)
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'credentials'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">سامانه‌ها و رمزها فقط خواندنی هستند؛ رمزها رمزنگاری‌شده ذخیره می‌شوند.</p>
        @foreach($credentialRows as $row)
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @foreach($notes as $note)
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $note }}</p>
            </div>
        @endforeach
    </div>
</div>

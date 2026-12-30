<div class="flex flex-col gap-5" dir="rtl">
    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">کارهای مدیریتی شما روی پروژه‌ها</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        زبانهٔ «وظایف» در صفحهٔ ویرایش هر پروژه، همهٔ وظایف آن پروژه را نشان می‌دهد. از همان‌جا می‌توانید وضعیت یا مسئول وظیفه را عوض کنید یا وظیفهٔ تازه‌ای برای این پروژه بسازید؛ لازم نیست به بخش «برد وظایف» بروید.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        با حذف موقت، پروژه از فهرست‌های عادی پنهان می‌شود؛ وظایف و گفتگوی آن باقی می‌مانند. چرخه‌های در حال اجرا یا پیش‌نویس لغو می‌شوند و با بازیابی پروژه به پیش‌نویس برمی‌گردند. پروژهٔ حذف‌شده پس از ۳۰ روز برای همیشه پاک می‌شود. در حذف دائمی، وظایف باقی می‌مانند و فقط از پروژه جدا می‌شوند؛ گروه گفتگو، پیام‌ها و سابقهٔ فعالیت خود پروژه نیز برای همیشه حذف می‌شوند.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        پروژه‌های حذف‌شده در فهرست مدیریت دیده می‌شوند. تا پیش از حذف خودکار، با «بازیابی» در همان ردیف می‌توانید آن‌ها را بازگردانید. گزینهٔ حذف برای پروژه‌های فعال و گزینهٔ بازیابی برای پروژه‌های حذف‌شده نمایش داده می‌شود.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        ستون «پیشرفت» در همین زبانه، درصد تکمیل چک‌لیست هر وظیفه را با یک نوار نشان می‌دهد؛ این عدد با درصد پیشرفت کلی پروژه که در ستون «پیشرفت» فهرست پروژه‌هاست فرق دارد.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        مالک پروژه می‌تواند در پنل کاربر، پروژهٔ تمام‌شده را آرشیو کند یا از آرشیو بیرون بیاورد. آرشیو با حذف فرق دارد و پروژهٔ آرشیوشده همچنان در فهرست مدیریت دیده می‌شود.
    </p>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        دکمهٔ «مشاهدهٔ برگهٔ کارکرد» کنار هر پروژه، گزارش کارکرد مالک همان پروژه را در زبانهٔ تازهٔ مرورگر باز می‌کند.
    </p>
    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">settings</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">تنظیمات پروژه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <p class="px-4 pt-3 text-[12px] text-[var(--md-sys-color-on-surface-variant)]">هر تغییر در این تنظیمات، از هر پنلی که انجام شود، خودکار با عنوان «تغییر تنظیمات پروژه» در فعالیت‌های پروژه (پنل کاربر) ثبت می‌شود.</p>
            @foreach([
                ['icon' => 'verified', 'label' => 'نیازمند تأیید مدیر پروژه', 'hint' => 'فعال‌سازی آن چرخهٔ تأیید را برای وظایف همین پروژه روشن می‌کند: وظیفه‌ای که «انجام‌شده» می‌شود تا تأیید مدیرِ پروژه در حالت «منتظر تأیید» می‌ماند. مدیر خودش اگر وظیفه را انجام دهد، خودکار تأیید می‌شود. اگر خاموش باشد، تأیید جداگانه لازم نیست.'],
                ['icon' => 'timer', 'label' => 'مهلت پیش‌فرض (ساعت)', 'hint' => 'عددی اختیاری. اگر وظیفه‌ای بدون مهلت ساخته شود، سامانه این تعداد ساعت را به زمان ساخت وظیفه اضافه می‌کند تا مهلت آن را تعیین کند. مهلت وظیفه از مهلت پروژه جلوتر نمی‌رود. وظیفهٔ قدیمیِ بدون مهلت هم اگر بیش از این ساعت باز بماند، نوار هشدار می‌گیرد. اگر خالی بماند هیچ‌کدام اعمال نمی‌شود.'],
                ['icon' => 'event_busy', 'label' => 'مهلت پروژه', 'hint' => 'تاریخ اختیاری و آخرین مهلت همهٔ وظایف این پروژه است. تقویم آن شمسی است و با دکمهٔ تقویم در نوار بالا میلادی می‌شود. در هر دو پنل نمی‌توان مهلت وظیفه را دیرتر از این تاریخ گذاشت. وظیفهٔ قدیمی که مهلت دیرتری دارد همچنان ویرایش می‌شود. مهلت پروژه نمی‌تواند در گذشته باشد. مالک پروژه هم این مقدار را در پنل کاربر می‌بیند و می‌تواند تغییر دهد.'],
                ['icon' => 'tune', 'label' => 'اطلاعات دلخواه وظایف', 'hint' => 'فهرستی از فیلدها (نام و عنوان) که بخش «اطلاعات دلخواه» وظایف این پروژه را از حالت آزاد (نام و مقدار دلخواه) به فرمی با همین فیلدها و عنوان فارسی تبدیل می‌کند. نام هر فیلد باید یکتا باشد و فقط از حروف کوچک انگلیسی، رقم و زیرخط (_) تشکیل شود.'],
                ['icon' => 'sell', 'label' => 'فهرست برچسب‌های مجاز', 'hint' => 'حداکثر ۳۰ برچسب (هر کدام تا ۳۰ کاراکتر). اگر این فهرست پر باشد، وظایف پروژه برای برچسب‌های تازه فقط از همین فهرست انتخاب می‌کنند؛ برچسب‌های قبلی وظایف می‌مانند. اگر خالی باشد، هر برچسبی مجاز است.'],
                ['icon' => 'archive', 'label' => 'بایگانی خودکار پس از (روز)', 'hint' => 'عدد اختیاری (پیش‌فرض ۴۵)؛ وظیفهٔ انجام‌شده و تأییدشده پس از گذشت این تعداد روز از تأیید یا آخرین تغییر، هرکدام دیرتر باشد، بایگانی می‌شود.'],
                ['icon' => 'library_add', 'label' => 'تنظیمات دلخواه', 'hint' => 'تنظیمات دلخواه (نام و مقدار) مالک پروژه، علاوه بر تنظیمات بالا. مثلاً escalation_days یعنی «چند روز تأخیر تا خبر دادن به مسئول پیگیری» و due_soon_hours یعنی «چند ساعت مانده به سررسید هشدار داده شود». مالک پروژه همین‌ها را در پنل کاربری هم می‌بیند و ویرایش می‌کند و تغییر در هر طرف در طرف دیگر هم دیده می‌شود؛ با حذف یک مورد، آن تنظیم از پروژه برداشته می‌شود. نام دلخواه به‌تنهایی قابلیت تازه‌ای ایجاد نمی‌کند. مواردی که نام یا مقدارشان خالی باشد نادیده گرفته می‌شود و نامی که با تنظیمات اصلی یکی باشد پذیرفته نمی‌شود.'],
            ] as $s)
                <div class="flex items-start gap-4 p-4 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[20px]">{{ $s['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-0.5">
                        <p class="text-[12.5px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $s['label'] }}</p>
                        <p class="text-[11.5px] text-[var(--md-sys-color-on-surface-variant)] leading-5 font-medium">{{ $s['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

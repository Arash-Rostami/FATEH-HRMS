@php
    $items = [
        ['icon' => 'visibility', 'label' => 'چه چیزی دیده می‌شود', 'hint' => 'گزارش‌های ثبت‌شده؛ گزارش لغوشده فقط با دسترسی «ویرایش» (یا گزارش خود شما). پیش‌نویس‌هایی که هنوز ثبت نشده‌اند دیده نمی‌شوند. تغییر وضعیت فقط با دسترسی «ویرایش» این بخش ممکن است و هیچ‌کس دربارهٔ گزارش خودش تصمیم نمی‌گیرد.'],
        ['icon' => 'folder', 'label' => 'گروه‌بندی بر اساس فرم', 'hint' => 'فهرست به‌طور پیش‌فرض بر اساس فرم گروه‌بندی شده است؛ فرم تازه‌تر بالاتر است و در هر گروه جدیدترین گزارش اول می‌آید.'],
        ['icon' => 'undo','label' => 'برگشت و باز کردن دوباره', 'hint' => 'گزارش در انتظار تأیید را «برگشت برای اصلاح» بزنید یا گزارش تأییدشده را «باز کردن دوباره» کنید. دلیل الزامی است و ثبت‌کننده آن را می‌بیند.'],
        ['icon' => 'block', 'label' => 'لغو گزارش', 'hint' => 'لغو قابل بازگشت نیست. ثبت‌کننده گزارش لغوشده و دلیل آن را فقط می‌خواند و می‌تواند برای همان مشخصات گزارش تازه ثبت کند.'],
        ['icon' => 'person_off', 'label' => 'تأییدکنندهٔ غیرفعال', 'hint' => 'اگر تأییدکننده غیرفعال یا حذف شده باشد، یا خود ثبت‌کننده باشد، گزارش منتظر می‌ماند. با فیلتر «منتظر تأییدکنندهٔ غیرفعال» آن‌ها را پیدا کنید و «تأیید به‌جای او» را بزنید. با یک تأیید، به‌جای همهٔ آن‌ها ثبت می‌شود.'],
        ['icon' => 'event_available', 'label' => 'ثبت دیرهنگام', 'hint' => 'از بالای فهرست، فرم، فرد و تاریخ را انتخاب کنید. اجازه فقط برای همان فرد و همان تاریخ است.'],
        ['icon' => 'download', 'label' => 'خروجی CSV', 'hint' => 'از بالای فهرست، فرم و در صورت نیاز جدول تکرارشونده را انتخاب کنید. فقط گزارش‌های تأییدشده می‌آیند. نام ستون‌ها همان کد فیلدهاست و با تغییر عنوان عوض نمی‌شود.'],
        ['icon' => 'key', 'label' => 'اتصال Power BI', 'hint' => 'با «کلید Power BI» نشانی و کلید فرم را بگیرید. کلید را در هدر Authorization به شکل Bearer بفرستید. برای جدول تکرارشونده ?table=کد_جدول و برای CSV ?format=csv را به نشانی اضافه کنید. با «لغو کلیدهای Power BI» دسترسی قطع می‌شود؛ با دسترسی «ویرایش» همهٔ کلیدهای فرم، وگرنه فقط کلیدهای خودتان.'],
        ['icon' => 'table_chart', 'label' => 'ساختار دادهٔ خروجی', 'hint' => 'گزینه‌ها با عنوانِ همان نسخه‌ای که گزارش با آن ثبت شده می‌آیند و ستون «کد_فیلد.code» کد ثابت گزینه است. بخش types در JSON نوع هر ستون را می‌گوید. اعداد تا ۶ رقم اعشار دارند و اگر عددی بدون خطا در قالب عددی جا نشود، به‌صورت متن می‌آید. نتیجهٔ محاسبه با بیش از ۲۴ رقم صحیح خالی می‌ماند. ردیف‌های جدول تکرارشونده با ‎_id‎ به گزارش وصل می‌شوند. ستون فیلدهای حذف‌شده باقی می‌ماند و تغییر عنوان فیلد نام ستون را عوض نمی‌کند.'],
        ['icon' => 'refresh', 'label' => 'به‌روزرسانی داده', 'hint' => 'هر درخواست همهٔ گزارش‌های تأییدشده را از نو می‌دهد؛ فیلتر تاریخ، صفحه‌بندی و به‌روزرسانی افزایشی وجود ندارد. تعداد درخواست‌ها در دقیقه محدود است.'],
        ['icon' => 'sync_problem','label' => 'تغییر هم‌زمان', 'hint' => 'اگر گزارش پس از باز شدن صفحه تغییر کرده باشد، اقدام شما انجام نمی‌شود. صفحه را تازه کنید.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">گزارش‌هایی که کارکنان با فرم‌ها ثبت کرده‌اند</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        پاسخ‌ها از این بخش ویرایش یا حذف نمی‌شوند. برای اصلاح، گزارش را برگردانید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">fact_check</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">رسیدگی به گزارش‌ها</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($items as $item)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $item['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $item['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $item['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

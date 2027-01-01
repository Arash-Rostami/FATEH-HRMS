@php
    $items = [
        ['icon' => 'edit_note', 'label' => 'پیش‌نویس و انتشار', 'hint' => 'ذخیره فقط پیش‌نویس شما را نگه می‌دارد. برای اینکه تغییر اعمال شود، در صفحهٔ مشاهدهٔ فرم «انتشار» را بزنید.'],
        ['icon' => 'verified_user', 'label' => 'تأیید پیش از انتشار', 'hint' => 'اگر «تأییدکنندگان پیش از انتشار» را انتخاب کنید، «انتشار» فرم را برای تأیید می‌فرستد و فرم پس از تأیید همهٔ آن‌ها منتشر می‌شود. منتشرکننده نمی‌تواند خودش تأییدکننده باشد. تا آن زمان ویرایش، انتشار و حذف ممکن نیست و نسخهٔ قبلی فعال می‌ماند. برای تغییر، «پس گرفتن از تأیید» را بزنید. اگر تأییدکننده‌ای برگشت بزند، دلیل آن در صفحهٔ مشاهدهٔ فرم دیده می‌شود. اگر تأییدکننده‌ای دیگر فعال نیست، درخواست را پس بگیرید.'],
        ['icon' => 'layers', 'label' => 'نسخه‌ها', 'hint' => 'هر انتشار یک نسخهٔ تازه می‌سازد. نسخهٔ منتشرشده تغییر نمی‌کند و فرم منتشرشده حذف نمی‌شود.'],
        ['icon' => 'lock', 'label' => 'باز و بسته کردن', 'hint' => '«بستن ثبت» بدون انتشار دوباره، ثبت پاسخ تازه را متوقف می‌کند. زمان باز و بسته شدن هم فوری اعمال می‌شود.'],
        ['icon' => 'format_list_numbered', 'label' => 'تعداد پرسش در هر صفحه', 'hint' => 'به‌طور پیش‌فرض هر صفحه تا ۱۰ پرسش دارد و فرم بلندتر چند گام می‌شود. عنوان‌های بخش و یادداشت‌ها پرسش حساب نمی‌شوند. برای صفحه‌هایی با تعداد دلخواه، در فیلدی از نوع «عنوان بخش» گزینهٔ «شروع صفحهٔ تازه» را روشن کنید. این تغییرها نیاز به انتشار دارند.'],
        ['icon' => 'group', 'label' => 'مخاطبان فرم', 'hint' => 'اگر نه همهٔ کارکنان، نه فرد و نه واحدی انتخاب شود، هیچ‌کس فرم را نمی‌بیند. تغییر آن‌ها و تأییدکنندگان نیاز به انتشار دارد.'],
        ['icon' => 'link', 'label' => 'لینک فرم', 'hint' => 'لینک هر فرم در صفحهٔ مشاهدهٔ آن قابل کپی است. لینک دسترسی تازه نمی‌دهد و فقط مخاطبان فرم می‌توانند آن را پر کنند.'],
        ['icon' => 'bookmark', 'label' => 'الگو و کپی', 'hint' => '«ذخیره به‌عنوان الگو» نسخه‌ای خصوصی می‌سازد که فقط خودتان می‌بینید. کپی و الگو مخاطبان و تأییدکنندگان را ندارند. برای دیدن آن، فیلتر «الگوها» را تغییر دهید و با «کپی فرم» از آن فرم تازه بسازید.'],
        ['icon' => 'swap_horiz', 'label' => 'گزارش‌های ثبت‌شده', 'hint' => 'از منوی «فرم‌ساز» وارد شوید و با دکمهٔ «گزارش‌های فرم» در بالای فهرست، گزارش‌ها را ببینید.'],
        ['icon' => 'list_alt', 'label' => 'گزارش‌های هر فرم', 'hint' => 'در صفحهٔ مشاهده و ویرایش هر فرم، فهرست گزارش‌های همان فرم دیده می‌شود و می‌توان هر گزارش را باز کرد یا خروجی CSV گرفت.'],
        ['icon' => 'bar_chart', 'label' => 'آمار', 'hint' => 'زبانهٔ «آمار» در صفحهٔ مشاهدهٔ فرم، تعداد گزارش‌های ثبت‌شده را به تفکیک وضعیت نشان می‌دهد. برای دیدن آن دسترسی مشاهدهٔ «گزارش‌های فرم» لازم است.'],
        ['icon' => 'sync_problem', 'label' => 'ویرایش هم‌زمان', 'hint' => 'اگر همکار دیگری پیش از شما فرم را ذخیره کرده باشد، ذخیرهٔ شما انجام نمی‌شود. صفحه را تازه کنید.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">«فرم» پرسش‌نامه یا گزارشی است که خودتان می‌سازید</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        فرم را می‌سازید، آن را منتشر می‌کنید و تعیین می‌کنید چه کسانی آن را پر کنند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">assignment</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">کار با فرم‌ها</p>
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

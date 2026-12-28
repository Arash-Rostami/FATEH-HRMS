@php
    $mbImage = convertToPersian((string) intdiv((int) config('uploads.image'), 1024));
    $mbVideo = convertToPersian((string) intdiv((int) config('uploads.video'), 1024));
    $ops = [
        [
            'icon' => 'view_carousel',
            'label' => 'ساخت و ویرایش فید',
            'hint' => 'فرم دو بخش دارد: «محتوا» با ویرایشگر متن (رنگ متن، تیتر، تراز، فهرست، نقل‌قول، هایلایت، پیوند) و «دسته‌بندی و محتوا» برای انتخاب دسته و رسانه. سامانه نام شما را به‌عنوان نویسنده ثبت می‌کند. هنگام ویرایش، نویسنده را نمی‌توان تغییر داد.',
        ],
        [
            'icon' => 'ballot',
            'label' => 'نظرسنجی و گزینه‌ها',
            'hint' => 'با انتخاب دستهٔ «نظرسنجی»، نوع رأی‌گیری و امکان ثبت نظر و واکنش را مشخص کنید. سپس دست‌کم ۲ و حداکثر ۱۰ گزینه اضافه کنید.',
        ],
        [
            'icon' => 'celebration',
            'label' => 'قرعه‌کشی نظرسنجی',
            'hint' => 'فقط در سازمان‌هایی که این امکان فعال است. هنگام ساخت نظرسنجی، قرعه‌کشی را روشن کنید و گزینه‌های مشمول، مهلت رأی، مجریان، تعداد برندگان و در صورت تمایل جایزه را تعیین کنید. پس از مهلت یا ثبت اولین برنده فقط جایزه و مجریان قابل تغییرند و رأی‌ها حذف نمی‌شوند. اعلانی برای قرعه‌کشی فرستاده نمی‌شود. با روشن کردن «ثبت در تقویم با شمارش معکوس»، مهلت در تقویم مخاطبان فید ثبت می‌شود: فید بدون محدودیت بخش به‌صورت رویداد عمومی، و فید محدود به بخش‌ها به‌صورت رویداد مشترک با اعضای همان بخش‌ها (با اعلان رویداد مشترک؛ شمارش معکوس را فقط همان اعضا می‌بینند). تغییر بخش‌های فید رویداد را هم به‌روز می‌کند. با خاموش کردن این گزینه، غیرفعال‌شدن یا حذف پست، رویداد پاک می‌شود؛ هم‌زمان فقط یک شمارش معکوس (نزدیک‌ترین) دیده می‌شود. با حذف یا جابه‌جایی گزینه‌های نظرسنجی، گزینه‌های مشمول باید دوباره انتخاب شوند. رویداد قرعه‌کشی فقط از همین پست مدیریت می‌شود: از تقویم پنل کاربری قابل ویرایش، جابه‌جایی، اشتراک یا حذف نیست و در فهرست رویدادهای مدیریت دیده نمی‌شود. برای فید محدود به واحدها، دست‌کم یکی از مجریان فعال (غیرمهمان) باید از همان واحدها باشد.',
        ],
        [
            'icon' => 'photo_library',
            'label' => 'تصویر و ویدیو',
            'hint' => 'می‌توانید تا ' . convertToPersian((string) config('uploads.max_files.feed_images')) . ' تصویر، هرکدام حداکثر ' . $mbImage . ' مگابایت، و یک ویدیو تا ' . $mbVideo . ' مگابایت اضافه کنید.',
        ],
        [
            'icon' => 'forum',
            'label' => 'بخش نظرات',
            'hint' => 'در صفحهٔ ویرایش، نظرات فید دیده می‌شوند — نظر و پاسخ‌ها به‌صورت زنجیره، گروه‌بندی‌شده بر اساس نوع. هر مورد فرستنده، تعداد پاسخ‌ها و زمان را نشان می‌دهد. دکمهٔ «مشاهده» متن کامل نظر و پاسخ‌ها را در یک پنجره باز می‌کند. ویرایش و حذف در دسترس است.',
        ],
        [
            'icon' => 'how_to_vote',
            'label' => 'بخش نظرسنجی (رأی‌ها)',
            'hint' => 'رأی‌ها برای هر رأی‌دهنده یک‌جا نمایش داده می‌شود: گزینه‌های انتخاب‌شده و تعداد رأی‌های او. فیلتر «نوع رأی‌دهنده» رأی‌های تک‌انتخابی را از چندانتخابی جدا می‌کند. حذف یک رأی‌دهنده، همهٔ رأی‌های او در این فید را پاک می‌کند.',
        ],
        [
            'icon' => 'add_reaction',
            'label' => 'بخش واکنش‌ها',
            'hint' => 'هر کاربر یک ایموجی ثبت کرده است. جدول بر اساس ایموجی گروه‌بندی می‌شود. مشاهده و حذف در دسترس است.',
        ],
        [
            'icon' => 'download',
            'label' => 'خروجی اکسل',
            'hint' => 'با عملیات گروهی «خروجی اکسل»، فیدهای انتخاب‌شده خروجی گرفته می‌شوند — شناسه، نویسنده، دسته، متن پاک‌شده، شمارش نظرات و واکنش‌ها، گزینه‌های نظرسنجی با تعداد رأی هرکدام، تاریخ شمسی و برای قرعه‌کشی: مهلت، جایزه و برندگان. رسانه در خروجی نیست.',
        ],
        [
            'icon' => 'toggle_on',
            'label' => 'وضعیت و مخاطبان',
            'hint' => 'کلید روشن/خاموش «وضعیت» (پیش‌فرض فعال) فید غیرفعال را فقط از پنل کاربر مخفی می‌کند — فهرست، نشان و اعلان خوانده‌نشده، جستجو و لینک مستقیم؛ مدیر سامانه همیشه همه را می‌بیند و نظرات، واکنش‌ها و رأی‌ها دست‌نخورده می‌مانند. «بخش‌های مخاطب» (departments) خالی = عمومی؛ با انتخاب واحد، فید فقط برای کاربران همان واحدها دیده می‌شود و اعلان فقط به آن‌ها می‌رسد. فیدهای قدیمی بدون تغییر عمومی و فعال می‌مانند. حذف همچنان در دسترس است.',
        ],
        [
            'icon' => 'visibility_off',
            'label' => 'فعال‌سازی/غیرفعال‌سازی گروهی',
            'hint' => '«فعال‌سازی انتخاب‌شده‌ها» و «غیرفعال‌سازی انتخاب‌شده‌ها» در منوی عملیات گروهی فقط برای کسانی که مجوز ویرایش دارند دیده می‌شود. هر مورد جداگانه به‌روز می‌شود تا اعلان‌ها و تغییرات وابسته درست انجام شوند. زبانه‌های «فعال/غیرفعال»، فیلترهای وضعیت و مخاطب و گروه‌بندی وضعیت نیز در فهرست هستند.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">admin_panel_settings</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">عملیات مدیریتی شما روی فیدها</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        شما می‌توانید فید بسازید، ویرایش کنید، نظرات/رأی‌ها/واکنش‌ها را بازبینی و حذف کنید و خروجی اکسل بگیرید. حذف یک فید، همهٔ وابسته‌های آن را هم پاک می‌کند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">build</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">کارهای قابل انجام</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($ops as $op)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $op['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $op['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $op['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                با تغییر دسته از «نظرسنجی» به دسته‌ای دیگر، تنظیمات نظرسنجی پاک می‌شود، اما رأی‌های قبلی باقی می‌مانند. در صورت نیاز، آن‌ها را از بخش رأی‌ها حذف کنید.
            </p>
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2 mt-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                زبانه‌های نظرها، نظرسنجی‌ها و واکنش‌ها ماژول جدا ندارند؛ هر کس بتواند فید را باز کند آن‌ها را می‌بیند و در صفحهٔ ویرایش می‌تواند مدیریتشان کند.
            </p>
        </div>
    </div>
</div>

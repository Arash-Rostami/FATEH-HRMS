<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">info</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">«فید» یک پست سازمانی است: متن، رسانه و در صورت نیاز یک نظرسنجی</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        هر فید توسط یک کاربر منتشر می‌شود و در یکی از پنج دسته قرار می‌گیرد. کاربران فیدها را در پنل کاربری (زبانهٔ اخبار) می‌بینند و می‌توانند نظر بدهند، واکنش نشان دهند و در نظرسنجی رأی بدهند. شما در این صفحه کل فیدها را نظارت می‌کنید: محتوا را بازبینی، ویرایش یا حذف می‌کنید و خروجی اکسل می‌گیرید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">category</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">دسته‌بندی‌های فید</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @php
                $cats = [
                    ['emoji' => '📢', 'label' => 'عمومی', 'hint' => 'اطلاع‌رسانی عمومی — بدون ویژگی خاص.'],
                    ['emoji' => '📅', 'label' => 'رویداد', 'hint' => 'اطلاع‌رسانی رویداد.'],
                    ['emoji' => '🎂', 'label' => 'تولد', 'hint' => 'تبریک تولد همکار.'],
                    ['emoji' => '🏆', 'label' => 'سالگرد کاری', 'hint' => 'جشن سالگرد استخدام.'],
                    ['emoji' => '📊', 'label' => 'نظرسنجی', 'hint' => 'فقط این دسته نظرسنجی دارد: تک‌انتخابی/چندانتخابی و فعال/غیرفعال بودن نظر و واکنش.'],
                ];
            @endphp
            @foreach($cats as $c)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] text-[20px]">{{ $c['emoji'] }}</span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $c['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $c['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">widgets</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">بخش‌های یک فید</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">edit_note</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">متن</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">محتوا با ویرایشگر متن (رنگ متن، تیتر، تراز، فهرست، نقل‌قول، هایلایت و پیوند) نوشته می‌شود و هنگام ذخیره، کدهای ناخواستهٔ ظاهری پاک می‌شود.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">photo_library</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">رسانه (تصویر و ویدیو)</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">می‌توانید تا {{ convertToPersian('8') }} تصویر و {{ convertToPersian('1') }} ویدیو به فید اضافه کنید.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">ballot</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">نظرسنجی (فقط دستهٔ نظرسنجی)</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">در دستهٔ نظرسنجی، گزینه‌ها و تنظیمات رأی‌گیری، نظر و واکنش را مشخص کنید. با «پنهان‌بودن نتایج» می‌توانید نتیجه را تا زمانی که تعیین می‌کنید یا برای همیشه در پنل کاربری از همه پنهان نگه دارید. در این حالت قرعه‌کشی فقط بین همهٔ رأی‌دهندگان انجام می‌شود، مگر آنکه مهلت نمایش نتایج حداکثر برابر مهلت قرعه‌کشی باشد.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">link</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">نظر، واکنش و رأی</p>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">هر فید سه بخش وابسته دارد: نظرات (با پاسخ‌ها)، نظرسنجی‌ها (رأی‌های کاربران) و واکنش‌ها (ایموجی). تعداد هر سه در جدول و صفحهٔ جزئیات دیده می‌شود.</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                حذف یک فید، همهٔ نظرات، واکنش‌ها و رأی‌های آن را هم پاک می‌کند. خروجی اکسل متن پاک‌شده، شمارش‌ها و نتایج نظرسنجی و قرعه‌کشی را صادر می‌کند، نه رسانه را.
            </p>
        </div>
    </div>
</div>
@php
    $signals = [
        [
            'icon' => 'mark_chat_unread',
            'chip' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'label' => 'نشان منو',
            'hint' => 'تا وقتی کاربر اعلان نخوانده‌ای از ' . convertToPersian('30') . ' روز اخیر دارد، کنار «اعلانات» در منو یک نقطه دیده می‌شود.',
        ],
        [
            'icon' => 'notifications_active',
            'chip' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'label' => 'زنگولهٔ اعلان',
            'hint' => 'با انتشار یا ویرایش اعلانِ تازه، کاربرانِ مخاطب در زنگ بالای صفحه خبردار می‌شوند. با زدن روی آن، اعلان باز و خوانده‌شده ثبت می‌شود.',
        ],
    ];
    $rules = [
        [
            'icon' => 'today',
            'label' => 'پنجرهٔ ' . convertToPersian('30') . ' روز',
            'hint' => 'اعلان تا ' . convertToPersian('30') . ' روز پس از انتشار تازه است. بعد از آن برچسبی ندارد و در نخوانده‌ها حساب نمی‌شود، ولی در فهرست می‌ماند.',
        ],
        [
            'icon' => 'mark_email_read',
            'label' => 'چه چیزی نقطه را خاموش می‌کند',
            'hint' => 'باز کردن متن کامل اعلان آن را خوانده‌شده می‌کند. اعلان‌های غیرفعال، خارج از واحد کاربر و سنجاق‌های قدیمی در نقطهٔ منو حساب نمی‌شوند. ویرایش اعلانی که بیش از ' . convertToPersian('30') . ' روز از انتشارش گذشته، خبر تازه‌ای نمی‌فرستد.',
        ],
        [
            'icon' => 'bolt',
            'label' => 'به‌روزرسانی خودکار',
            'hint' => 'با ساخت، ویرایش، حذف یا خوانده‌شدن اعلان، نقطهٔ منو خودبه‌خود درست می‌شود و لازم نیست کاری بکنید.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">notifications_active</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">هر اعلان دو نشانه می‌سازد: نشان منو و زنگولهٔ اعلان</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        کاربر می‌تواند خبر را از فهرست زنگ کنار بزند، ولی نقطهٔ کنار «اعلانات» تا وقتی اعلان تازهٔ نخوانده‌ای مانده روشن است.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">notifications</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">دو نشانهٔ اعلان</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($signals as $s)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $s['chip'] }}">
                            <span class="material-symbols-rounded text-[22px]">{{ $s['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $s['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $s['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">rule</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">قواعد تازگی و خوانده‌شدن</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($rules as $r)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                            <span class="material-symbols-rounded text-[20px]">{{ $r['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $r['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $r['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر کاربر گفت «خبر را کنار زدم ولی نقطه هنوز روشن است»، ایرادی نیست؛ باید خود اعلان را باز کند.
            </p>
        </div>
    </div>
</div>
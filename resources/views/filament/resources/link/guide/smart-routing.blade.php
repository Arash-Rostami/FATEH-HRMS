@php
    $rows = [
        [
            'icon' => 'alt_route',
            'label' => 'مسیریابی هوشمند چگونه کار می‌کند؟',
            'hint' => 'وقتی کاربر صفحهٔ لینک‌ها را باز می‌کند، سامانه آی‌پی او را با فهرست شما مقایسه می‌کند. اگر در فهرست باشد لینک به آدرس داخلی می‌رود، وگرنه به آدرس خارجی.',
        ],
        [
            'icon' => 'apartment',
            'label' => 'آی‌پی‌ها را کامل وارد کنید',
            'hint' => 'هر آی‌پی را جداگانه و کامل بنویسید و اینتر بزنید. بازه یا الگو پذیرفته نمی‌شود؛ فقط آی‌پیِ دقیقاً برابر، داخلی حساب می‌شود.',
        ],
        [
            'icon' => 'link',
            'label' => 'دو کادر با هم',
            'hint' => '«آدرس داخلی» و «آی‌پی‌های شبکه داخلی» یا هر دو پر باشند یا هر دو خالی؛ وگرنه فرم ذخیره نمی‌شود.',
        ],
        [
            'icon' => 'swap_horiz',
            'label' => 'باز شدن لینک برای کاربر',
            'hint' => 'آدرس داخلی در همان زبانهٔ مرورگر باز می‌شود و آدرس خارجی در زبانهٔ جدید.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">alt_route</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">مسیریابی هوشمند: یک لینک، دو مقصد</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        با مسیریابی هوشمند، یک لینک کاربرِ داخل شبکه و کاربرِ بیرون را به دو آدرس متفاوت می‌برد. این قابلیت فقط برای لینک نوع «داخلی» است و با «آدرس داخلی» و «آی‌پی‌های شبکه داخلی» تنظیم می‌شود. اگر این دو خالی باشند، همه به «آدرس خارجی» می‌روند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">route</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">نکات مسیریابی</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($rows as $r)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $r['icon'] }}</span>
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
                با فیلتر «مسیریابی هوشمند» لینک‌های دوآدرسی را پیدا کنید. با بردن موس روی نشان آن ستون، تعداد آی‌پی‌ها را می‌بینید.
            </p>
        </div>
    </div>
</div>
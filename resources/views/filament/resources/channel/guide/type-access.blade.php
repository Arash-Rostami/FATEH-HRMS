@php
    $types = [
        [
            'icon' => 'campaign',
            'label' => 'عمومی',
            'code' => 'open',
            'chip' => 'bg-success-100 text-success-700',
            'hint' => 'کاربران می‌توانند گروه را در «کاوش» پیدا کنند و بدون دعوت عضو شوند. وقتی گروهی عمومی می‌شود، اعضای تازه می‌توانند پیام‌های قبلی را هم ببینند.',
        ],
        [
            'icon' => 'lock',
            'label' => 'خصوصی',
            'code' => 'private',
            'chip' => 'bg-warning-100 text-warning-700',
            'hint' => 'این گروه در «کاوش» دیده نمی‌شود. مالک یا مدیر گروه می‌تواند عضو اضافه کند. خصوصی کردن گروه، دسترسی اعضای فعلی را برنمی‌دارد.',
        ],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">lock</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">دو نوع گروه — عمومی و خصوصی — تفاوت در نحوهٔ عضویت</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        نوع گروه فقط نحوهٔ عضویت را تعیین می‌کند و بر محتوای پیام‌ها یا دسترسی اعضای فعلی اثر ندارد. ستون «نوع» برای گروه عمومی و خصوصی رنگ و آیکون متفاوتی دارد. مدیر سامانه از صفحهٔ ویرایش، و مالک یا مدیر گروه از «اطلاعات گروه» در پنل کاربر می‌توانند نوع گروه را تغییر دهند؛ گروه‌های مرتبط با پروژه همیشه خصوصی می‌مانند.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">category</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">دو نوع گروه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($types as $t)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $t['chip'] }}">
                            <span class="material-symbols-rounded text-[22px]">{{ $t['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $t['label'] }}</p>
                            <code class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface-variant)] border border-[var(--md-sys-color-outline-variant)]/50">{{ $t['code'] }}</code>
                        </div>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{{ $t['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">group</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">مدل عضویت — دعوت‌شده در برابر واردشده</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">person_add</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">دعوت‌شده</p>
                    </div>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">کسی که مالک یا مدیر گروه اضافه‌اش کرده اما هنوز وارد گروه نشده است. کنار گروه در نوار کناری‌اش نقطهٔ «جدید» می‌بیند و تا وقتی وارد نشود، پیام‌ها برایش خوانده‌نشده می‌مانند.</p>
                </div>
            </div>
            <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                <div class="shrink-0 mt-0.5">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[22px]">login</span>
                    </span>
                </div>
                <div class="flex-1 flex flex-col gap-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">واردشده</p>
                    </div>
                    <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">با اولین ورود به گروه، نقطهٔ «جدید» برداشته می‌شود. از آن پس فقط پیام‌هایی که بعد از آخرین پیام خوانده‌شده رسیده‌اند، خوانده‌نشده حساب می‌شوند. ستون «تاریخ ورود به گروه» در جدول اعضا (صفحهٔ ویرایش) این را نشان می‌دهد.</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                مالک از لحظهٔ ساخت گروه، عضو واردشده است و هیچ‌وقت «دعوت‌شده» حساب نمی‌شود.
            </p>
        </div>
    </div>
</div>

@php
    $tabs = [
        ['icon' => 'list', 'label' => 'همه اسناد', 'badge' => null, 'hint' => 'تمام اسناد (فعال/در بررسی/منسوخ) در یک فهرست، مرتب بر اساس آخرین به‌روزرسانی. زبانهٔ پیش‌فرض.'],
        ['icon' => 'check_circle', 'label' => 'فعال', 'badge' => 'success', 'hint' => 'تنها سندهایی که کاربران در پنل خود می‌بینند. تعداد آن‌ها با رنگ سبز نشان داده می‌شود.'],
        ['icon' => 'hourglass_empty', 'label' => 'در حال بررسی', 'badge' => 'warning', 'hint' => 'سندهایی که هنوز منتشر نشده‌اند و کاربران آن‌ها را نمی‌بینند. تعداد آن‌ها با رنگ زرد نشان داده می‌شود.'],
        ['icon' => 'cancel', 'label' => 'منسوخ شده', 'badge' => 'danger', 'hint' => 'سندهایی که کاربران دیگر نمی‌بینند، ولی در فهرست مدیریت می‌مانند. تعداد آن‌ها با رنگ قرمز نشان داده می‌شود.'],
    ];

    $filters = [
        ['icon' => 'rule', 'label' => 'فیلتر نوع (اسناد/سوابق)', 'hint' => 'فقط اسناد، فقط سوابق یا هر دو را نشان می‌دهد.'],
        ['icon' => 'corporate_fare', 'label' => 'فیلتر واحد سازمانی', 'hint' => 'می‌توانید چند واحد را انتخاب کنید. سندهایی که برای «همه واحدها» منتشر شده‌اند هم دیده می‌شوند.'],
        ['icon' => 'account_tree', 'label' => 'گروه‌بندی خودکار', 'hint' => 'می‌توانید فهرست را بر اساس عنوان‌های برچسب‌ها و اطلاعات تکمیلی گروه‌بندی کنید. عنوان‌هایی که فقط در فاصله یا بزرگی حروف فرق دارند، یک گروه می‌شوند.'],
    ];
@endphp

<div class="flex flex-col gap-5" dir="rtl">

    <div class="flex items-center gap-3 px-1">
        <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">tab</span>
        <p class="text-[14px] font-black text-[var(--md-sys-color-on-surface)]">چهار زبانه و فیلترهای فهرست</p>
    </div>
    <p class="text-[12.5px] text-[var(--md-sys-color-on-surface-variant)] leading-7 font-medium px-1">
        برای دیدن اسناد بر اساس وضعیت از زبانه‌ها استفاده کنید. تعدادها ممکن است تا {{ convertToPersian('15') }} دقیقه با اطلاعات فعلی فاصله داشته باشند. نمایش زبانه‌ها را می‌توانید در تنظیمات خود خاموش کنید.
    </p>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-primary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-primary-container)]">list</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-primary-container)]">چهار زبانه</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($tabs as $t)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $t['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $t['label'] }}</p>
                            @if($t['badge'])
                                <span @class([
                                    'text-[10px] font-bold px-2 py-0.5 rounded-md',
                                    'bg-[var(--md-sys-color-success-container)] text-[var(--md-sys-color-on-success-container)]' => $t['badge'] === 'success',
                                    'bg-[var(--md-sys-color-warning-container)] text-[var(--md-sys-color-on-warning-container)]' => $t['badge'] === 'warning',
                                    'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]' => $t['badge'] === 'danger',
                                ])>{{ match($t['badge']) { 'success' => 'سبز', 'warning' => 'زرد', 'danger' => 'قرمز' } }}</span>
                            @endif
                        </div>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $t['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] shadow-md shadow-[var(--md-sys-color-shadow)]/5 overflow-hidden animate-slide-up-fade">
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-tertiary-container)] flex items-center gap-2">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-tertiary-container)]">tune</span>
            <p class="text-[13px] font-black text-[var(--md-sys-color-on-tertiary-container)]">برچسب‌ها و گروه‌بندی</p>
        </div>
        <div class="divide-y divide-[var(--md-sys-color-outline-variant)]">
            @foreach($filters as $f)
                <div class="flex items-start gap-4 p-5 hover:bg-[var(--md-sys-color-surface-container)] transition-colors duration-300">
                    <div class="shrink-0 mt-0.5">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[22px]">{{ $f['icon'] }}</span>
                        </span>
                    </div>
                    <div class="flex-1 flex flex-col gap-1.5">
                        <p class="text-[13px] font-black text-[var(--md-sys-color-on-surface)]">{{ $f['label'] }}</p>
                        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] leading-6 font-medium">{!! $f['hint'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-3.5 bg-[var(--md-sys-color-surface-container-lowest)] border-t border-[var(--md-sys-color-outline-variant)]">
            <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-2">
                <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">lightbulb</span>
                اگر تعداد صفر باشد، عددی کنار زبانه دیده نمی‌شود.
            </p>
        </div>
    </div>
</div>
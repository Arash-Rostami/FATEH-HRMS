@php
    $tabs = [
        ['id' => 'routing', 'icon' => 'alt_route', 'label' => 'باز کردن پیوندها'],
        ['id' => 'recent', 'icon' => 'history', 'label' => 'اخیراً باز شده'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $routingRows = [
        ['icon' => 'alt_route', 'color' => 'primary', 'label' => 'انتخاب خودکار آدرس', 'text' => 'بعضی لینک‌های داخلی دو آدرس دارند. اگر در شبکهٔ سازمان باشید آدرس داخلی باز می‌شود و اگر بیرون باشید آدرس اینترنتی. لازم نیست خودتان چیزی انتخاب کنید.'],
        ['icon' => 'apartment', 'color' => 'tertiary', 'label' => 'همان زبانه یا زبانهٔ جدید', 'text' => 'آدرس داخلی در همین زبانهٔ مرورگر باز می‌شود و آدرس اینترنتی در زبانهٔ جدید.'],
        ['icon' => 'search', 'color' => 'primary', 'label' => 'جست‌وجو', 'text' => 'دکمهٔ جست‌وجو در پایین صفحه را بزنید و بخشی از عنوان یا توضیح لینک را بنویسید.'],
        ['icon' => 'center_focus_strong', 'color' => 'tertiary', 'label' => 'آمدن از جست‌وجوی سراسری', 'text' => 'اگر لینکی را از جست‌وجوی سراسری باز کنید، فقط همان لینک را می‌بینید. برای دیدن بقیه، دکمهٔ بستن کنار «نتیجهٔ جستجو» را بزنید.'],
        ['icon' => 'subject', 'color' => 'secondary', 'label' => 'توضیح لینک', 'text' => 'اگر لینک توضیحی داشته باشد، با بردن نشانگر موس روی آن، توضیح را می‌بینید.'],
        ['icon' => 'content_copy', 'color' => 'primary', 'label' => 'کپی آدرس', 'text' => 'در نمای ریلی، دکمهٔ کپی گوشهٔ بالای هر کارت، آدرس را بدون باز کردن لینک کپی می‌کند. در رایانه با بردن موس روی کارت دیده می‌شود و در گوشی همیشه پیداست.'],
        ...(tenantOff('links:launch') ? [] : [['icon' => 'apps', 'color' => 'tertiary', 'label' => 'نمای شبکه‌ای', 'text' => 'در این نما همهٔ لینک‌ها کوچک‌تر و کنار هم می‌آیند. ۹ لینک اول شماره دارند و با زدن Alt و همان شماره باز می‌شوند.']]),
        ['icon' => 'swap_horiz', 'color' => 'secondary', 'label' => 'داخلی و خارجی', 'text' => 'در نمای ریلی، روی گوشی بالای صفحه «داخلی» یا «خارجی» را انتخاب کنید. در رایانه هر دو بخش زیر هم هستند و اگر لینک‌ها زیاد باشند، با دکمه‌های کناری جابه‌جا می‌شوید.'],
        ['icon' => 'public_off', 'color' => 'primary', 'label' => 'بخش خالی', 'text' => 'پیام «تعریف نشده» یعنی مدیر سامانه هنوز لینکی برای آن بخش ثبت نکرده است.'],
    ];

    $recentRows = [
        ['icon' => 'history', 'color' => 'tertiary', 'label' => 'کجا دیده می‌شود؟', 'text' => 'بعد از باز کردن اولین لینک، کادر «اخیراً باز شده» بالای صفحه می‌آید. اگر بسته است، روی عنوانش بزنید.'],
        ['icon' => 'star', 'color' => 'secondary', 'label' => 'حداکثر ' . convertToPersian('6') . ' لینک', 'text' => convertToPersian('6') . ' لینکی که آخر از همه باز کرده‌اید می‌ماند و با لینک تازه، قدیمی‌ترین کنار می‌رود.'],
        ['icon' => 'delete_sweep', 'color' => 'primary', 'label' => 'پاک کردن', 'text' => 'دکمهٔ «پاک کردن» این فهرست را خالی می‌کند. خود لینک‌ها حذف نمی‌شوند.'],
    ];

    $notes = [
        'ممکن است یک لینک برای همکار شما آدرس دیگری باز کند. این اشکال نیست؛ به محل اتصال هر نفر بستگی دارد.',
        'فهرست «اخیراً باز شده» فقط در همین مرورگر ذخیره می‌شود و در دستگاه یا مرورگر دیگر دیده نمی‌شود.',
        'ترتیب لینک‌ها را مدیر سامانه تعیین می‌کند.',
    ];
@endphp

<div x-data="{ tab: 'routing' }">
    <div class="flex p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($tabs as $tab)
            <button
                type="button"
                @click="tab = '{{ $tab['id'] }}'"
                :class="tab === '{{ $tab['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 flex flex-col items-center justify-center gap-0.5 px-1.5 py-2 rounded-xl text-[11px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[18px]">{{ $tab['icon'] }}</span>
                <span class="leading-tight text-center">{{ $tab['label'] }}</span>
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'routing'" x-cloak class="space-y-3">
        @foreach($routingRows as $s)
            @php
                $chipClasses = match ($s['color']) {
                    'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                    'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                    'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $s['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $s['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $s['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="tab === 'recent'" x-cloak class="space-y-3">
        @foreach($recentRows as $s)
            @php
                $chipClasses = match ($s['color']) {
                    'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                    'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                    'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $chipClasses }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $s['icon'] }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $s['label'] }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $s['text'] }}</p>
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

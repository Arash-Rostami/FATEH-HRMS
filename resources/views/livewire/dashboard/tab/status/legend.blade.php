@php
    $showFilterHint = $showFilterHint ?? true;
    $tierTexts = [
        \App\Enums\SkillTier::Endorsed->value => 'حداقل ' . \App\Models\SkillUser::ENDORSEMENT_SATURATION_CAP . ' همکار این مهارت را در این فرد تأیید کرده‌اند.',
        \App\Enums\SkillTier::Active->value => 'این همکار اخیراً (در بازهٔ زمانی فعال) از این مهارت استفاده کرده است.',
        \App\Enums\SkillTier::Unused->value => 'برای این مهارت هنوز تأیید کافی ثبت نشده است. سابقه‌ای از استفادهٔ اخیر آن هم ثبت نشده است.',
    ];

    $tabs = [
        ['id' => 'levels', 'icon' => 'workspace_premium', 'label' => 'سطوح'],
        ['id' => 'signals', 'icon' => 'military_tech', 'label' => 'نشان‌ها'],
        ['id' => 'structure', 'icon' => 'account_tree', 'label' => 'ساختار'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    if (tenantOff('status:chart')) {
        $tabs = array_values(array_filter($tabs, fn($t) => $t['id'] !== 'structure'));
    }
@endphp

<div x-data="status()">
    <div class="flex flex-wrap gap-y-1 p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/30">
        @foreach($tabs as $t)
            @continue(!$showFilterHint && $t['id'] === 'notes')
            <button
                type="button"
                @click="tab = '{{ $t['id'] }}'"
                :class="tab === '{{ $t['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 flex items-center justify-center gap-1.5 px-2 py-2 rounded-xl text-[12px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[17px]">{{ $t['icon'] }}</span>
                <span class="leading-tight text-center">{{ $t['label'] }}</span>
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'levels'" x-cloak class="space-y-2">
        <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">
            مهارت‌ها بر اساس میزان تأیید همکاران و تازگی استفاده، به‌ترتیب تأییدشده ← فعال ← آماده مشارکت مرتب می‌شوند و نشان رنگی زیر روی هر کارت نمایش داده می‌شود.
        </p>

        @foreach(\App\Enums\SkillTier::cases() as $tier)
            <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $tier->badgeClasses() }}">
                    <span class="material-symbols-rounded text-[16px]">{{ $tier->icon() }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $tier->label() }}</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $tierTexts[$tier->value] }}</p>
                </div>
            </div>
        @endforeach

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ (new \App\Models\SkillUser())->dormantBadgeClasses() }}">
                <span class="material-symbols-rounded text-[16px]">history</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">کم‌فعالیت</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">مهارت «تأییدشده»ای که بیش از {{ \App\Models\SkillUser::ACTIVE_WINDOW_DAYS }} روز از آخرین استفادهٔ ثبت‌شده‌اش گذشته؛ همچنان در بالای فهرست می‌ماند اما کم‌رنگ‌تر نمایش داده می‌شود.</p>
            </div>
        </div>
    </div>

    <div x-show="tab === 'signals'" x-cloak class="space-y-2">
        @php
            $silverSample = new \App\Models\SkillUser(['endorsements_count' => 1]);
            $goldSample = new \App\Models\SkillUser(['endorsements_count' => \App\Models\SkillUser::ENDORSEMENT_SATURATION_CAP]);
        @endphp
        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $silverSample->endorsementMetalClasses() }}">
                    <span class="material-symbols-rounded text-[16px]" style="font-variation-settings:'FILL' 1">military_tech</span>
                </span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $goldSample->endorsementMetalClasses() }}">
                    <span class="material-symbols-rounded text-[16px]" style="font-variation-settings:'FILL' 1">military_tech</span>
                </span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">نشان نقره‌ای و طلایی تأیید</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">نشان نقره‌ای («تأیید تک‌نفره» یا «تأیید چندنفره» روی هاور) یعنی این مهارت را حداقل یک همکار تأیید کرده اما هنوز به آستانهٔ {{ \App\Models\SkillUser::ENDORSEMENT_SATURATION_CAP }} تأیید نرسیده؛ با رسیدن به این آستانه، نشان طلایی می‌شود و مهارت به سطح «تأییدشده» ارتقا می‌یابد.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">school</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">آمادهٔ راهنمایی</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">با فعال‌کردن گزینهٔ «آماده راهنمایی» کنار جستجوی مهارت، فقط همکارانی نمایش داده می‌شوند که مایل به راهنمایی دیگران در این مهارت هستند.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)]">
                <span class="material-symbols-rounded text-[16px]">celebration</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">مناسبت‌های امروز</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">نوار بالای فهرست فقط وقتی نمایش داده می‌شود که امروز، روز تولد یا سالگرد شروع همکاری یکی از همکاران باشد. کارمندان با وضعیت «پایان‌یافته» و کاربران نوع «مهمان» هرگز نمایش داده نمی‌شوند.</p>
            </div>
        </div>

        @unless(tenantOff('service-badges'))
            <div wire:key="status-legend-service" class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)]">
                    <span class="material-symbols-rounded text-[16px]">sunny</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">نشان‌های سابقهٔ همکاری</p>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">پس از یک سال کامل همکاری، نشان سابقه کنار کارت همکار دیده می‌شود. هر ستاره یک سال، هر ماه پنج سال و هر خورشید ده سال را نشان می‌دهد. برای دیدن زمان باقی‌مانده تا نشان بعدی، «درباره من» را باز کنید.</p>
                </div>
            </div>
        @endunless

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">domain</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">نشان رزرو امروز</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">وقتی همکاری امروز میز کار، پارکینگ یا اتاق جلسه‌ای را رزرو کرده باشد، رزرو او در صفحهٔ جزئیات کارت (علامت +) در ردیف «رزرو» دیده می‌شود، و برای میز کار شمارهٔ داخلی هم در ردیف «داخلی» می‌آید؛ دکمهٔ تماس آن ابتدا شمارهٔ دفتر را می‌گیرد و بعد داخلی را وارد می‌کند (اگر شمارهٔ دفتر تنظیم نشده باشد، دکمهٔ تماس داخلی نمایش داده نمی‌شود)، و دکمهٔ کپی شمارهٔ کامل را برمی‌دارد.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">self_improvement</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">نشان حالت تمرکز</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">وقتی همکاری حالت تمرکز را در تنظیمات خودش فعال کرده باشد، آیکون نشان وضعیتِ او به‌جای نشانِ معمولِ «مشغول» به آیکون یوگا تغییر می‌کند — نه فقط اینجا، بلکه روی آواتارِ او در همهٔ ماژول‌ها (پیام‌رسان، گروه‌ها، پروژه، تیکت، نظرات و خانه). نگه‌داشتن نشانگر یا لمس آن، ساعتِ پایانِ تمرکز («متمرکز تا ۱۵:۳۰») یا «حالت تمرکز فعال» (برای تمرکزِ بدون مدت) را نشان می‌دهد.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">radio_button_checked</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">نقطهٔ آنلاین و نشان وضعیت</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">گوشهٔ بالا-چپ آواتار، نقطهٔ آنلاین است: پر یعنی در ۱۰ دقیقهٔ اخیر فعال بوده، توخالی یعنی آفلاین. گوشهٔ پایین-راست، نشان وضعیتی است که خودِ همکار انتخاب کرده. این دو مستقل‌اند و هر دو با نگه‌داشتن یا لمس، توضیح می‌دهند. رنگ کادر کارت هم از همان وضعیت می‌آید. «مرخصی» و «مأموریت» برچسب «پاسخ‌گو نیست» می‌گیرند و در نوار «حاضر» خانه نمی‌آیند.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                <span class="material-symbols-rounded text-[16px]">add</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">جزئیات کارت</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">کارت‌ها همیشه هم‌اندازه و مربع‌اند. با زدن علامت «+» پایین کارت، جزئیات همکار باز می‌شود. می‌توانید سابقه، واحد، مهارت‌ها و رزرو امروز را ببینید. راه‌های ارتباطی در بخش‌های موبایل ({{ tenantOff('notify:sms') ? 'تماس' : 'تماس و پیامک' }})، داخلی (تماس از طریق شمارهٔ دفتر و کپی) و پیام (گفتگو و ایمیل) در دسترس‌اند. برای بستن کارت، دکمهٔ بستن یا Esc را بزنید. در وضعیت «بی‌حوصله» اطلاعات تماس پنهان می‌ماند.@unless(tenantOff('notify:sms')) با دکمهٔ پیامک، پنجرهٔ نوشتن پیام (حداکثر ۱۴۰ نویسه) باز می‌شود؛ پیام با نام شما شروع می‌شود و در هر دقیقه حداکثر ۳ پیامک می‌توانید بفرستید؛ زبانهٔ «پیش‌نمایش موبایل» همان متنی را که ارسال می‌شود، با نام شما در ابتدا و نام سامانه در انتها و تعداد بخش‌های پیامک، روی صفحهٔ یک گوشی نشان می‌دهد.@endunless</p>
            </div>
        </div>
    </div>

    <div x-show="tab === 'structure'" x-cloak>
        <div class="flex p-1 mb-4 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/30">
            @foreach([
                ['id' => 'layout', 'icon' => 'account_tree', 'label' => 'ساختار و سطح‌بندی'],
                ['id' => 'interact', 'icon' => 'open_with', 'label' => 'تعامل و نما'],
            ] as $sub)
                <button
                    type="button"
                    @click="structureSub = '{{ $sub['id'] }}'"
                    :class="structureSub === '{{ $sub['id'] }}'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                    class="flex-1 flex items-center justify-center gap-1.5 px-2 py-2 rounded-xl text-[12px] font-bold transition-all duration-200"
                >
                    <span class="material-symbols-rounded text-[17px]">{{ $sub['icon'] }}</span>
                    {{ $sub['label'] }}
                </button>
            @endforeach
        </div>

        <div x-show="structureSub === 'layout'" x-cloak class="space-y-2">
        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">account_tree</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">ساختار سازمانی</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">نمای ساختار سازمانی، همکاران را بر اساس واحد و جایگاه شغلی نشان می‌دهد. رئیس هیئت مدیره و مدیرعامل در رأس سازمان، و در هر دپارتمان بالاترین رتبه به‌عنوان سرپرست آن دپارتمان نمایش داده می‌شود و سایر اعضا، همگی زیر همان سرپرست و بر اساس رتبه (و در رتبهٔ برابر، به‌ترتیب نام) پایین‌تر می‌آیند؛ مدیر سیستم می‌تواند ترتیب فرد را دستی تعیین کند. خط اتصال از کارت سرپرست به اعضا فقط وقتی کشیده می‌شود که بالاترین رتبهٔ دپارتمان سرپرست یا بالاتر باشد؛ اگر ارشد یا کارشناس باشد، او به‌عنوان سرپرست نمایش داده نمی‌شود و همهٔ اعضا (از جمله خودش) زیر هم، با خطی که مستقیم از عنوان دپارتمان می‌آید، فهرست می‌شوند. اگر سرپرستِ یک دپارتمان دو دپارتمان زیرمجموعه یا بیشتر داشته باشد، کنار نام او نشانی با تعداد آن‌ها نمایش داده می‌شود. اگر مدیرعاملی از سوی مدیر سیستم به‌عنوان شرکتِ زیرمجموعه علامت‌گذاری شده باشد، همچنان در ردیف بالای چارت و هم‌رتبهٔ رئیس هیئت‌مدیره/مدیرعامل می‌ماند (کمی پایین‌تر)، و دپارتمان خودش و دپارتمان‌های تابع آن با رنگ پس‌زمینهٔ متفاوت نمایش داده می‌شوند.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">stacked_bar_chart</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">سطح‌بندی و زیرمجموعه‌کردن دپارتمان‌ها</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">در تنظیمات ادمین، هر دپارتمان یک «سطح نمایش» (۰، ۱ یا ۲) و به‌دلخواه یک «زیرمجموعه واحد» دارد. سطح ۰ یعنی آن دپارتمان اصلاً در نمودار نمایش داده نمی‌شود؛ همهٔ دپارتمان‌ها روی همان خط پایه کنار هم می‌نشینند و سطح ۲ فقط کمی پایین‌تر با یک رابط بلندتر جدا می‌شود، نه در ردیف کاملاً مجزا. دپارتمانی که زیرمجموعه دپارتمان دیگری تعریف شده باشد، به‌صورت تودرتو زیر همان دپارتمان نمایش داده می‌شود.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
                <span class="material-symbols-rounded text-[16px]">apartment</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">واحد و بخش داخل دپارتمان</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">اگر واحد یا بخشِ همکاری در مشخصات او تعیین شده باشد، به‌جای کارت ساده در فهرست اعضا، داخل یک خوشهٔ برچسب‌دار با نام همان واحد/بخش نمایش داده می‌شود تا عضویت مستقیم در دپارتمان از عضویت در واحد/بخش زیرمجموعه آن قابل تشخیص باشد.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
                <span class="material-symbols-rounded text-[16px]">supervisor_account</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">سرپرست دپارتمان (بالفعل)</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">سامانه در نمودار، ارشدترین عضوِ نمایش‌داده‌شدهٔ هر دپارتمان را در جایگاه سرپرست نشان می‌دهد. اگر آن فرد در فهرست فعلی نباشد، نفر بعدی بر اساس رتبه در همان جایگاه دیده می‌شود.</p>
            </div>
        </div>
        </div>

        <div x-show="structureSub === 'interact'" x-cloak class="space-y-2">
        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                <span class="material-symbols-rounded text-[16px]">unfold_more</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">باز و بسته‌کردن دپارتمان‌ها</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">برای دپارتمان‌های بزرگ می‌توانید روی عنوان دپارتمان یا نشان <span class="material-symbols-rounded text-[12px] align-middle">unfold_more</span> روی کارت سرپرست بزنید تا اعضا جمع شوند؛ وضعیت باز/بسته‌شدن ذخیره می‌ماند و با باز کردن پنجرهٔ جزئیات همکار یا تغییر فیلترها از بین نمی‌رود.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">pan_tool</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">جابه‌جایی افقی نمودار</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">وقتی ساختار بزرگ‌تر از صفحه شود، روی نمودار کلیک نگه دارید و بکشید تا در هر جهت (افقی و عمودی) جابه‌جا شود (نشانگر ماوس به شکل دست تغییر می‌کند). دو راه برای باز کردن ابزارک چهارجهته (جابه‌جایی با کلیک در بالا/پایین/چپ/راست) وجود دارد: دکمهٔ شناور <span class="material-symbols-rounded text-[12px] align-middle">open_with</span> ثابت در گوشهٔ پایین-راست صفحه، یا نشانگر <span class="material-symbols-rounded text-[12px] align-middle">swipe</span> که هنگام نگه‌داشتن ماوس روی ردیف، همراه اشاره‌گر حرکت می‌کند؛ در موبایل نمودار را با انگشت می‌کشید.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[16px]">auto_stories</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">جزئیات و زیرمجموعه‌ها</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">با کلیک روی هر کارت، پنجرهٔ «درباره من» باز می‌شود و بخش «زیرمجموعه‌ها»، افراد زیرنظر او را بر اساس رتبه نشان می‌دهد؛ کلیک روی هر زیرمجموعه نیز پنجرهٔ همان همکار را باز می‌کند.</p>
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]">
                <span class="material-symbols-rounded text-[16px]">filter_alt</span>
            </div>
            <div class="min-w-0">
                <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">اثر فیلترها بر نمای ساختاری</p>
                <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">فیلتر وضعیت حضور، جستجوی مهارت و دسته‌بندی‌ها روی نمای ساختاری هم اعمال می‌شود؛ بنابراین با فعال‌کردن یک فیلتر، فقط بخشی از ساختار که شرط آن را برآورده می‌کند نمایش داده می‌شود.</p>
            </div>
        </div>
        </div>
    </div>

    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @if($showFilterHint)
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">نشان سطح مهارت فقط روی کارت‌هایی نمایش داده می‌شود که یک فیلتر مهارت فعال است؛ در حالت عادی (بدون فیلتر مهارت) این نشان دیده نمی‌شود.</p>
            </div>
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">در نمای کارتی، ابتدا حداکثر ۴۸ همکار را می‌بینید. برای دیدن موارد بعدی، «بارگذاری بیشتر» را بزنید. جست‌وجو و فیلترها همهٔ همکاران را در نظر می‌گیرند. نمای ساختار سازمانی همهٔ نتایج فیلتر را یک‌جا نشان می‌دهد.</p>
            </div>
        @endif
    </div>
</div>

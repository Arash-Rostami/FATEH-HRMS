@php
    $tabs = [
        ['id' => 'rules', 'icon' => 'visibility', 'label' => 'دیدن و ویرایش'],
        ['id' => 'schedule', 'icon' => 'schedule', 'label' => 'زمان‌بندی'],
        ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
    ];

    $subTabs = [
        ['id' => 'drag', 'icon' => 'drag_indicator', 'label' => 'کشیدن'],
        ['id' => 'display', 'icon' => 'view_week', 'label' => 'نوار و بنر'],
        ['id' => 'view', 'icon' => 'view_quilt', 'label' => 'نما و بزرگ‌نمایی'],
    ];

    $ruleRows = [
        ['icon' => 'lock', 'color' => 'gold', 'label' => 'رویداد خصوصی', 'text' => 'فقط شما و کسانی که مستقیماً با آن‌ها به اشتراک گذاشته‌اید می‌بینند.'],
        ['icon' => 'public', 'color' => 'sapphire', 'label' => 'رویداد عمومی', 'text' => 'همه آن را می‌بینند. رویداد تازه از اول عمومی است؛ اگر شخصی است، کلید «حریم خصوصی» را روشن کنید.'],
        ['icon' => 'edit', 'color' => 'amethyst', 'label' => 'ویرایش و حذف', 'text' => 'فقط سازندهٔ رویداد می‌تواند آن را تغییر دهد، حذف کند یا با دیگران به اشتراک بگذارد. رویدادهای قرعه‌کشی و برد وظایف را از همان بخش خودشان تغییر دهید.'],
        ['module' => 'reservation', 'icon' => 'event_seat', 'color' => 'sage', 'label' => 'رزروهای شما', 'text' => 'رزروهای فعال شما خودشان در تقویم می‌آیند و فقط خودتان می‌بینید (رزرو جلسه را طرف دیگر هم می‌بیند). برای تغییر یا لغو به بخش «رزرو» بروید. رزرو ۷ روزه یا بیشتر فقط روز شروع و پایان علامت می‌خورد.'],
        ['icon' => 'alarm', 'color' => 'error', 'label' => 'یادآوری رویداد', 'text' => 'در زمانی که انتخاب کرده‌اید، زمان‌سنج سامانه خودش شمارش معکوس را شروع می‌کند و سر ساعت رویداد زنگ می‌زند.'],
        ['module' => 'reminder', 'icon' => 'alarm', 'color' => 'sapphire', 'label' => 'یادآورهای شخصی', 'text' => 'یادآورهایی که جداگانه ساخته‌اید هم در تقویم دیده می‌شوند، ولی از اینجا تغییر نمی‌کنند. اگر اعلانشان را عقب انداخته باشید، تعداد ساعت مانده کنارشان نوشته می‌شود.'],
        ['icon' => 'link', 'color' => 'neutral', 'label' => 'پیوند رویداد', 'text' => 'روی کارت رویداد خودتان، «کپی» را بزنید تا پیوند مستقیم آن را برای دیگران بفرستید. رویداد را از جستجوی سراسری سامانه هم می‌توانید پیدا کنید.'],
    ];

    $scheduleGroups = [
        'drag' => [
            ['icon' => 'drag_indicator', 'color' => 'amethyst', 'label' => 'تغییر ساعت', 'text' => 'در نمای روزانه و هفتگی، رویداد خودتان را بالا یا پایین بکشید. رزروها، رویدادهای دیگران و مناسبت‌ها جابه‌جا نمی‌شوند.'],
            ['icon' => 'open_in_full', 'color' => 'amethyst', 'label' => 'تغییر مدت', 'text' => 'لبهٔ پایین رویداد خودتان را بکشید. مدت، ۱۵ دقیقه‌ای کم و زیاد می‌شود؛ از ۱۵ دقیقه تا ۸ ساعت و حداکثر تا پایان روز.'],
            ['icon' => 'edit', 'color' => 'amethyst', 'label' => 'ویرایش با کلیک', 'text' => 'روی رویداد خودتان بزنید تا فرم ویرایش باز شود. اگر روی رزرو بزنید، پیامی شما را به بخش «رزرو» راهنمایی می‌کند.'],
            ['icon' => 'schedule', 'color' => 'error', 'label' => 'خط ساعت الان', 'text' => 'خطی ساعت الان را نشان می‌دهد و خودش جلو می‌رود. نمای روزانه برای امروز روی همین ساعت و برای روزهای دیگر روی اولین رویداد باز می‌شود.'],
        ],
        'display' => [
            ['module' => 'reservation', 'icon' => 'event_seat', 'color' => 'sage', 'label' => 'رزرو در تقویم', 'text' => 'رزرو ساعتی مثل رویداد کنار ساعت‌ها می‌نشیند و رزرو تمام‌روز یا چندروزه بالای ستون‌ها دیده می‌شود.'],
            ['icon' => 'cake', 'color' => 'amethyst', 'label' => 'مناسبت‌ها', 'text' => 'تولد، سالگرد همکاری (و اولین روز کاری همکار تازه) و تعطیلی‌ها بالای هر روز می‌آیند. در نمای روزانه اگر بیش از ۳ مورد باشد، بقیه با «مورد دیگر» باز می‌شوند.'],
            ['icon' => 'event', 'color' => 'neutral', 'label' => 'رویدادهای هم‌زمان', 'text' => 'کنار هم چیده می‌شوند و هرچه طولانی‌تر باشند، کارتشان بلندتر است.'],
            ['icon' => 'nightlight', 'color' => 'sapphire', 'label' => 'پیش از ۶ صبح', 'text' => 'جدول ساعت از ۶ صبح تا نیمه‌شب است. رویدادهای زودتر را در فهرست همان روز در نمای ماهانه ببینید.'],
            ['icon' => 'more_time', 'color' => 'neutral', 'label' => 'ساعت روی کارت', 'text' => 'رویداد بیشتر از ۳۰ دقیقه، ساعت شروع و پایان را نشان می‌دهد؛ کوتاه‌ترها فقط ساعت شروع را.'],
        ],
        'view' => [
            ['icon' => 'date_range', 'color' => 'sapphire', 'label' => 'رفتن به یک تاریخ', 'text' => 'روی نام ماه یا بازهٔ بالای تقویم بزنید و از تقویم کوچک روز دلخواه را انتخاب کنید. پیکان‌های کنار «امروز» یک روز جلو و عقب می‌روند.'],
            ['icon' => 'beach_access', 'color' => 'error', 'label' => 'تعطیلی‌های ماه', 'text' => 'عدد کنار عنوان صفحه، تعداد روزهای تعطیل رسمی همان ماه است.'],
            ['icon' => 'visibility_off', 'color' => 'neutral', 'label' => 'پنهان‌کردن جمعه', 'text' => 'در نمای هفتگی می‌توانید ستون جمعه را پنهان کنید؛ چیزی حذف نمی‌شود.'],
            ['icon' => 'smartphone', 'color' => 'neutral', 'label' => 'در گوشی', 'text' => 'نوع نما را از منوی «ابزارهای بیشتر» انتخاب کنید. رویدادها به‌صورت فهرست می‌آیند؛ با «روز انتخاب‌شده» و «کل ماه» یا «کل هفته» بین آن‌ها جابه‌جا شوید.'],
            ['icon' => 'open_in_full', 'color' => 'neutral', 'label' => 'بزرگ‌نمایی', 'text' => 'در رایانه، تقویم را تمام‌صفحه کنید. برای خروج Esc را بزنید یا بیرون آن کلیک کنید.'],
        ],
    ];

    $notes = [
        ['sms' => true, 'icon' => 'sms', 'color' => 'sapphire', 'title' => 'پیامک تبریک', 'text' => 'کنار تولد و سالگرد همکاران دکمهٔ پیامک است. متن را خودتان بنویسید یا «ساخت هوشمند» را بزنید و پیش از ارسال، «پیش‌نمایش موبایل» را ببینید. برای خودتان یا همکاری که شماره ندارد یا در مرخصی و مأموریت است، دکمه نمی‌آید.'],
        ['sms' => true, 'icon' => 'check_circle', 'color' => 'sage', 'title' => 'ارسال فقط یک بار', 'text' => 'بعد از ارسال، دکمه پنهان می‌شود و «ارسال شد» می‌بینید. اگر در دستگاه دیگری دوباره دکمه را دیدید، پیامک تکراری فرستاده نمی‌شود.'],
        ['icon' => 'filter_list', 'color' => 'amethyst', 'title' => 'فیلتر روز', 'text' => 'اگر روزی چند جور مورد داشته باشد، بالای فهرست همان روز می‌توانید فقط تولد، تعطیلی، رویداد و مانند آن را ببینید.'],
        ['icon' => 'palette', 'color' => 'gold', 'title' => 'آیکون‌ها', 'text' => 'معنی آیکون‌ها زیر تقویم ماهانه نوشته شده است. آیکون قرمز گروه یعنی رویداد مشترکی تا ۲۴ ساعت دیگر دارید.'],
        ['icon' => 'share', 'color' => 'sapphire', 'title' => 'اشتراک‌گذاری', 'text' => 'همکاران را تک‌تک یا گروهی انتخاب کنید. رویداد خصوصی فقط برای شما و آن‌ها دیده می‌شود. برای لغو، تیک همکار را بردارید.'],
        ['icon' => 'hourglass_top', 'color' => 'gold', 'title' => 'بنر شمارش معکوس', 'text' => 'برای رویدادهای مهم، بالای صفحه شمارش معکوس می‌بینید. با بستن آن، تا فردا دیگر نشان داده نمی‌شود.'],
        ['icon' => 'sync_problem', 'color' => 'error', 'title' => 'اگر تغییر برگشت', 'text' => 'اگر رویداد همین لحظه جای دیگری تغییر کرده باشد، جابه‌جایی شما برمی‌گردد. صفحه را تازه کنید و دوباره امتحان کنید.'],
    ];

    $notes = array_values(array_filter($notes, fn ($note) => ! (($note['sms'] ?? false) && tenantOff('notify:sms'))));
    $moduleOn = fn ($row) => ! isset($row['module']) || ! tenantOff($row['module']);
    $ruleRows = array_filter($ruleRows, $moduleOn);
    $scheduleGroups = array_map(fn ($rows) => array_filter($rows, $moduleOn), $scheduleGroups);

    $chipClasses = function ($color) {
        return match ($color) {
            'sapphire' => 'bg-[var(--tool-sapphire-bg)] text-[var(--tool-sapphire-color)]',
            'gold' => 'bg-[var(--tool-gold-bg)] text-[var(--tool-gold-color)]',
            'amethyst' => 'bg-[var(--tool-amethyst-bg)] text-[var(--tool-amethyst-color)]',
            'sage' => 'bg-[var(--tool-sage-bg)] text-[var(--tool-sage-color)]',
            'error' => 'bg-[var(--md-sys-color-error-container)]/50 text-[var(--md-sys-color-error)]',
            'neutral' => 'bg-[var(--md-sys-color-surface-container-high)] text-[var(--md-sys-color-on-surface-variant)]',
        };
    };
@endphp

<div x-data="{ tab: 'rules', sub: 'drag' }">
    <div class="flex p-1 mb-4 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($tabs as $t)
            <button
                type="button"
                @click="tab = '{{ $t['id'] }}'"
                :class="tab === '{{ $t['id'] }}'
                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-md'
                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-[13px] font-bold transition-all duration-200"
            >
                <span class="material-symbols-rounded text-[17px]">{{ $t['icon'] }}</span>
                <span>{{ $t['label'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- TAB 1: Rules --}}
    <div x-show="tab === 'rules'" x-cloak class="space-y-2">
        @foreach($ruleRows as $row)
            @php $isLong = mb_strlen($row['text']) > 190; @endphp
            <div
                x-data="{ expanded: false }"
                @if($isLong) @click="expanded = !expanded" @endif
                class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition-colors {{ $isLong ? 'cursor-pointer' : '' }} bg-[var(--md-sys-color-surface-container-highest)]"
            >
                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                    <span class="material-symbols-rounded text-[15px]">{{ $row['icon'] }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $row['label'] }}</p>
                        @if($isLong)
                            <span class="text-[10px] font-semibold text-[var(--md-sys-color-primary)] flex items-center gap-0.5 shrink-0">
                                <span x-text="expanded ? 'بستن' : 'بیشتر'"></span>
                                <span class="material-symbols-rounded text-[13px] transition-transform duration-200" :class="expanded ? 'rotate-180' : ''">expand_more</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-[12px] leading-5 text-[var(--md-sys-color-on-surface-variant)]" :class="(!expanded && {{ $isLong ? 'true' : 'false' }}) ? 'line-clamp-2' : ''">
                        {{ $row['text'] }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- TAB 2: Schedule --}}
    <div x-show="tab === 'schedule'" x-cloak class="space-y-3">
        <div class="flex flex-wrap p-1 bg-[var(--md-sys-color-surface-container-high)]/50 rounded-xl">
            @foreach($subTabs as $s)
                <button
                    type="button"
                    @click="sub = '{{ $s['id'] }}'"
                    :class="sub === '{{ $s['id'] }}'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-sm'
                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                    class="flex-1 flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[12px] font-bold transition-all duration-200"
                >
                    <span class="material-symbols-rounded text-[15px]">{{ $s['icon'] }}</span>
                    {{ $s['label'] }}
                </button>
            @endforeach
        </div>

        @foreach($scheduleGroups as $subId => $rows)
            <div x-show="sub === '{{ $subId }}'" x-cloak class="space-y-2">
                @foreach($rows as $row)
                    <div
                        class="flex items-start gap-3 rounded-xl px-3 py-2.5 bg-[var(--md-sys-color-surface-container-highest)]"
                    >
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($row['color']) }}">
                            <span class="material-symbols-rounded text-[15px]">{{ $row['icon'] }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                            <p class="text-[12px] leading-5 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- TAB 3: Scannable Categorized Notes --}}
    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @foreach($notes as $note)
            @php $isLongNote = mb_strlen($note['text']) > 190; @endphp
            <div
                x-data="{ expanded: false }"
                @if($isLongNote) @click="expanded = !expanded" @endif
                class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition-colors {{ $isLongNote ? 'cursor-pointer' : '' }} bg-[var(--md-sys-color-surface-container-highest)]"
            >
                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $chipClasses($note['color']) }}">
                    <span class="material-symbols-rounded text-[15px]">{{ $note['icon'] }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $note['title'] }}</p>
                        @if($isLongNote)
                            <span class="text-[10px] font-semibold text-[var(--md-sys-color-primary)] flex items-center gap-0.5 shrink-0">
                                <span x-text="expanded ? 'بستن' : 'بیشتر'"></span>
                                <span class="material-symbols-rounded text-[13px] transition-transform duration-200" :class="expanded ? 'rotate-180' : ''">expand_more</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-[12px] leading-5 text-[var(--md-sys-color-on-surface-variant)]" :class="(!expanded && {{ $isLongNote ? 'true' : 'false' }}) ? 'line-clamp-2' : ''">
                        {{ $note['text'] }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>
</div>

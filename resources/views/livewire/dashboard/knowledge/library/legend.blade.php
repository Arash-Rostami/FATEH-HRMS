@php
    $tabs = [
        ['id' => 'playback', 'label' => 'پخش و پیشرفت', 'icon' => 'play_circle'],
        ['id' => 'materials', 'label' => 'متن جلسه و یادداشت', 'icon' => 'edit_note'],
        ['id' => 'tips', 'label' => 'نکات', 'icon' => 'info'],
    ];
    $sections = [
        'playback' => [
            ['icon' => 'search', 'title' => 'پیدا کردن رسانه', 'text' => 'جست‌وجو عنوان رسانه‌ها و جلسه‌ها را می‌گردد. با دکمه‌های «صوتی»، «تصویری»، «سری‌ها» و «در حال یادگیری» فهرست را کوتاه کنید. «پخش‌های اخیر» هم بالای فهرست است.'],
            ['icon' => 'history', 'title' => 'ادامه از جای توقف', 'text' => 'پخش کمی قبل از جایی که متوقف شدید ادامه پیدا می‌کند. جلسهٔ تمام‌شده از اول پخش می‌شود. عقب‌رفتن، درصد پیشرفت را کم نمی‌کند.'],
            ['icon' => 'tune', 'title' => 'سرعت، صدا و جلسهٔ بعد', 'text' => 'سرعت و صدای انتخابی شما می‌ماند. جلسهٔ بعد خودکار پخش می‌شود؛ در رایانه با «توقف پس از این جلسه» جلوی آن را بگیرید. اگر اشتباهی جلسه را عوض کردید، «ادامهٔ جلسهٔ قبلی» را بزنید.'],
            ['icon' => 'keyboard', 'title' => 'کلیدهای میان‌بُر', 'text' => 'کلید فاصله: پخش و توقف. پیکان‌ها یا J و L: ده ثانیه عقب و جلو. N و P: جلسهٔ بعد و قبل. M: قطع و وصل صدا. F: تمام‌صفحه در ویدیو.'],
            ['icon' => 'push_pin', 'title' => 'سنجاق، رنگ و یادآوری', 'text' => 'رسانه را بالای فهرست سنجاق کنید، به ردیف آن رنگ بدهید یا یادآوری بگذارید. سنجاق و رنگ فقط در همین مرورگر می‌مانند.'],
            ['icon' => 'view_column', 'title' => 'جدول جلسه‌ها', 'text' => 'ستون‌هایی را که لازم ندارید پنهان کنید یا جدول را فشرده کنید. انتخاب شما می‌ماند.'],
            ['icon' => 'fiber_new', 'title' => 'نشان «جدید»', 'text' => 'رسانه تا ' . convertToPersian((int) config('media.new_days', 30)) . ' روز پس از انتشار «جدید» است. با اولین پخش، این نشان برداشته می‌شود.'],
            ['icon' => 'cloud_sync', 'title' => 'ذخیرهٔ پیشرفت', 'text' => 'پیشرفت شما خودکار ذخیره می‌شود. اگر به صفحهٔ دیگری بروید، پخش متوقف می‌شود.'],
            ['icon' => 'lock', 'title' => 'جلسه‌های منتشرنشده', 'text' => 'تاریخ انتشار کنارشان نوشته شده و از همان روز پخش می‌شوند. اگر فهرست به‌روز نشد، «تلاش دوباره» را بزنید.'],
        ],
        'materials' => [
            ['icon' => 'subtitles', 'title' => 'متن و بخش‌های جلسه', 'text' => 'اگر جلسه متن داشته باشد، روی هر بخش یا جمله بزنید تا پخش به همان‌جا برود. در متن جست‌وجو هم می‌توانید بکنید.'],
            ['icon' => 'bookmark_add', 'title' => 'یادداشت شخصی', 'text' => 'برای همان لحظهٔ پخش یادداشت بگذارید؛ فقط خودتان آن را می‌بینید. با زدن زمان آن به همان لحظه برمی‌گردید و با «کپی یادداشت‌ها» همه را یک‌جا برمی‌دارید.'],
            ['icon' => 'done_all', 'title' => 'ثبت پایان جلسه', 'text' => 'اگر جلسه را قبلاً دیده یا شنیده‌اید، آن را تمام‌شده ثبت کنید. این کار برگشت ندارد.'],
            ['icon' => 'link', 'title' => 'فرستادن یک لحظه', 'text' => '«کپی پیوند این لحظه» را بزنید و برای همکار بفرستید. اگر دسترسی داشته باشد، پخش را که بزند از همان لحظه شروع می‌شود.'],
            ['icon' => 'folder_open', 'title' => 'گزارش‌های مرتبط', 'text' => 'اگر رسانه گزارشی همراه داشته باشد، از زبانهٔ «گزارش‌های مرتبط» دانلودش کنید.'],
        ],
    ];
    $notes = ['با «نشان کردن» رسانه‌های دلخواهتان را جدا کنید و بعد «فقط نشان‌شده‌ها» را روشن کنید. نشان‌ها فقط در همین مرورگر می‌مانند.', 'اینجا فقط رسانه‌هایی را می‌بینید که برای همه یا واحد شما منتشر شده‌اند.', 'برای رفتن به گزارش‌ها، دکمهٔ «کتابخانه» کنار عنوان صفحه را بزنید.', 'اگر فایلی در مرورگر پخش نشد، آن را دانلود کنید.'];
@endphp
<div>
    <div class="flex p-1 mb-5 bg-[var(--md-sys-color-surface-variant)]/40 rounded-2xl">
        @foreach($tabs as $tab)
            <button type="button" data-tab="{{ $tab['id'] }}" x-on:click="setLegendTab($el.dataset.tab)" :aria-selected="legendTab === $el.dataset.tab" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-[13px] font-bold text-[var(--md-sys-color-on-surface-variant)] aria-selected:bg-[var(--md-sys-color-primary)] aria-selected:text-[var(--md-sys-color-on-primary)]"><span class="material-symbols-rounded text-lg">{{ $tab['icon'] }}</span>{{ $tab['label'] }}</button>
        @endforeach
    </div>
    @foreach($sections as $id => $rows)
        <div data-tab="{{ $id }}" x-show="legendTab === $el.dataset.tab" class="space-y-2">
            @foreach($rows as $row)
                <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3"><span class="material-symbols-rounded h-8 w-8 rounded-lg flex items-center justify-center shrink-0 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">{{ $row['icon'] }}</span><div><h3 class="text-[12px] font-bold mb-0.5">{{ $row['title'] }}</h3><p class="text-[12px] leading-6">{{ $row['text'] }}</p></div></div>
            @endforeach
        </div>
    @endforeach
    <div x-show="legendTab === 'tips'" x-cloak class="space-y-2">@foreach($notes as $note)<div class="flex items-start gap-2 px-1"><span class="material-symbols-rounded text-[15px] mt-0.5 opacity-70">info</span><p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $note }}</p></div>@endforeach</div>
</div>

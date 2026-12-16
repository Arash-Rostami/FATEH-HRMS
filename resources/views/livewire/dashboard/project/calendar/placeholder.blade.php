<div class="w-full h-full flex flex-col gap-5 md:gap-6 animate-fade" x-data="{ calView: 'grid' }" @project-calendar-refresh.window="$wire.refreshCalendar()" role="status" aria-label="در حال بارگذاری تقویم">
    <div class="mx-1 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 sm:p-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="rounded-xl shrink-0"/>
            <div class="flex flex-col gap-2 flex-1">
                <x-ui.loaders.skeleton.bar width="w-24" height="h-3.5"/>
                <x-ui.loaders.skeleton.bar width="w-40" height="h-2.5"/>
            </div>
        </div>
        <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="shrink-0"/>
    </div>

    <div class="flex flex-col gap-1.5 md:gap-2 px-1 md:px-2">
        <div class="grid grid-cols-7 gap-1.5 md:gap-2">
            @for($i = 0; $i < 7; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-3" class="mx-auto max-w-10"/>
            @endfor
        </div>
        <div class="grid grid-cols-7 gap-1.5 md:gap-2">
            @for($i = 0; $i < 35; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-14" class="aspect-[1/0.85] rounded-2xl shadow-sm !bg-[var(--md-sys-color-surface-container-highest)]"/>
            @endfor
        </div>
    </div>

    <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="4"/>
</div>

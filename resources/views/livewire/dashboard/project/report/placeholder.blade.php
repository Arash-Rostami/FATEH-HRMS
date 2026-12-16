<div class="mt-4 flex flex-col gap-4 animate-fade" @project-report-refresh.window="$wire.refreshReport()" role="status" aria-label="در حال بارگذاری گزارش">
    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 sm:p-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="rounded-xl shrink-0"/>
            <div class="flex flex-col gap-2 flex-1">
                <x-ui.loaders.skeleton.bar width="w-24" height="h-3.5"/>
                <x-ui.loaders.skeleton.bar width="w-40" height="h-2.5"/>
            </div>
        </div>
        <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="shrink-0"/>
    </div>
    <x-ui.loaders.skeleton.table-stripe :columns="6" :rows="6"/>
    <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm px-4 md:px-6 py-3">
        @for($i = 0; $i < 3; $i++)
            <div class="flex items-center gap-3">
                <x-ui.loaders.skeleton.bar width="w-[30px]" height="h-[30px]" class="!rounded-full shrink-0"/>
                <div class="flex flex-col gap-1.5">
                    <x-ui.loaders.skeleton.bar width="w-20" height="h-3"/>
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-2.5"/>
                </div>
            </div>
        @endfor
    </div>
</div>

<div class="mt-4 flex flex-col gap-4 animate-fade" x-on:project-activity-refresh.window="$wire.refreshActivity()" role="status" aria-label="در حال بارگذاری فعالیت‌ها و نظرات">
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

    @for($i = 0; $i < 3; $i++)
        <div class="flex items-start gap-3">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="rounded-[28%] shrink-0"/>
            <div class="flex-1 min-w-0 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 flex flex-col gap-2">
                <x-ui.loaders.skeleton.bar width="w-1/4" height="h-3"/>
                <x-ui.loaders.skeleton.bar width="w-full" height="h-3.5"/>
                <x-ui.loaders.skeleton.bar width="w-3/5" height="h-3.5"/>
            </div>
        </div>
    @endfor
</div>

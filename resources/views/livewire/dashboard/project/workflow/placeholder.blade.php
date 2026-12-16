<div class="animate-fade" @project-workflow-refresh.window="$wire.refreshWorkflow()" role="status" aria-label="در حال بارگذاری چرخه‌های کاری">
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <div class="flex-1 min-w-0 flex flex-col gap-2">
            <x-ui.loaders.skeleton.bar width="w-28" height="h-3.5"/>
            <x-ui.loaders.skeleton.bar width="w-2/3" height="h-2.5"/>
        </div>
        <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="rounded-lg"/>
    </div>

    <div class="space-y-3">
        @for($i = 0; $i < 2; $i++)
            <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 sm:p-5 flex flex-col gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 flex-1 min-w-0">
                        <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="rounded-xl shrink-0"/>
                        <div class="flex flex-col gap-2 flex-1 pt-0.5">
                            <x-ui.loaders.skeleton.bar width="w-1/3" height="h-4"/>
                            <x-ui.loaders.skeleton.bar width="w-16" height="h-5"/>
                        </div>
                    </div>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="rounded-lg shrink-0"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="rounded-xl"/>
            </div>
        @endfor
    </div>
</div>

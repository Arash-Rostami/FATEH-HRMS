<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" role="status" aria-label="در حال بارگذاری تحلیل‌های سازمانی">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title icon="analytics" title="تحلیل‌های سازمانی" short="تحلیل‌ها">
            <x-slot:actions>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="flex flex-col gap-5 lg:gap-6">
            <div class="flex items-center justify-between gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-4 sm:p-5 shadow-sm">
                <div class="flex min-w-0 items-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-36" height="h-4"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-6" height="h-6" class="shrink-0"/>
            </div>

            <div class="flex min-h-[420px] flex-col overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                <div class="flex flex-wrap items-center gap-3 px-5 py-4">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-3" class="ms-auto"/>
                </div>
                <div class="flex flex-wrap gap-2 px-5">
                    @for ($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-8"/>
                    @endfor
                </div>
                <div class="px-5 pt-3">
                    <x-ui.loaders.skeleton.bar width="w-full md:w-2/3" height="h-3"/>
                </div>
                <div class="p-4 lg:p-5">
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-[340px]"/>
                </div>
            </div>
        </div>
    </div>
</div>

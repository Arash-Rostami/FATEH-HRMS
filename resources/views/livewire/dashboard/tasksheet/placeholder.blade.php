<div dir="rtl"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto"
     role="status" aria-label="در حال بارگذاری تسک‌شیت">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper flex flex-col gap-4">
        <x-ui.title icon="assignment_turned_in" title="تسک‌شیت">
            <x-slot:actions>
                <div class="flex items-center gap-1.5">
                    @unless(tenantOff('taskboard'))
                        <x-ui.loaders.skeleton.bar width="w-28" height="h-8" class="max-sm:!w-8"/>
                    @endunless
                    @unless(tenantOff('projects'))
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                    @endunless
                </div>
                <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl max-md:hidden"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div>
            <x-ui.loaders.skeleton.bar width="w-full" height="h-3" class="max-w-3xl"/>
            <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3" class="mt-1 md:hidden"/>
        </div>

        <div class="flex items-center justify-between gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-4 sm:p-5 shadow-sm">
            <div class="flex min-w-0 items-center gap-3">
                <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl shrink-0"/>
                <div class="flex min-w-0 flex-col gap-1.5">
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-28 sm:w-40" height="h-3"/>
                </div>
            </div>
            <x-ui.loaders.skeleton.bar width="w-6" height="h-6" class="shrink-0"/>
        </div>

        <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-5 flex flex-col gap-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @for($i = 0; $i < 6; $i++)
                    <div class="rounded-xl bg-[var(--md-sys-color-surface-container-low)] px-3.5 py-3 flex flex-col gap-2">
                        <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3"/>
                        <x-ui.loaders.skeleton.bar width="w-1/2" height="h-6"/>
                    </div>
                @endfor
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @for($i = 0; $i < 3; $i++)
                <div @class(['rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 flex flex-col gap-2', 'max-lg:hidden' => $i > 1])>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-3"/>
                    <x-ui.loaders.skeleton.bar width="w-4/5" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-1/3" height="h-3"/>
                </div>
            @endfor
        </div>

        <div class="flex flex-col gap-3">
            <x-ui.loaders.skeleton.bar width="w-20" height="h-4"/>
            @for($i = 0; $i < 2; $i++)
                <div class="flex flex-wrap items-center gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                    <x-ui.loaders.skeleton.bar width="w-7" height="h-7" class="shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-14" height="h-5"/>
                    <x-ui.loaders.skeleton.bar width="w-32" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-3" class="max-sm:hidden"/>
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-3" class="max-sm:hidden"/>
                    <x-ui.loaders.skeleton.bar width="w-20" height="h-3" class="hidden md:block"/>
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-7"/>
                </div>
            @endfor
        </div>

        <div class="flex flex-col gap-3">
            <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
            <div class="flex flex-wrap items-center gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                <x-ui.loaders.skeleton.bar width="w-7" height="h-7" class="shrink-0"/>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-3" class="max-sm:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-3" class="hidden md:block"/>
            </div>
        </div>

        <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm px-4 py-3 flex items-center gap-2">
            <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="shrink-0"/>
            <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="shrink-0"/>
            <x-ui.loaders.skeleton.bar width="w-20" height="h-4"/>
        </div>
    </div>
</div>

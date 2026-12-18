<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" role="status" aria-label="در حال بارگذاری گزارش‌ساز">
    <div class="max-w-[88rem] mx-auto page-wrapper flex flex-col gap-4">
        <x-ui.title icon="auto_awesome" :ai="true" title="گزارش‌ساز">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-28" height="h-8" class="max-sm:!w-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-[4.25rem]" height="h-9" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
            <div class="max-lg:order-2 flex flex-col gap-4">
                <x-ui.loaders.skeleton.report/>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl max-md:hidden"/>
                </div>
            </div>
            <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                @for($i = 0; $i < 4; $i++)
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                @endfor
            </div>
        </div>
    </div>
</div>

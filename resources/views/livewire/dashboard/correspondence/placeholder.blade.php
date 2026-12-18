<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" role="status" aria-label="در حال بارگذاری نامه‌ها">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper flex flex-col gap-4">
        <x-ui.title icon="mail" :title="$title">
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

        @if($tab === 'table')
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap gap-2">
                    @for($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-20" height="h-9" @class(['!rounded-xl', 'max-md:hidden' => $i > 1])/>
                    @endfor
                </div>
                <div class="md:hidden">
                    <x-ui.loaders.skeleton.table-stripe :columns="3" :rows="5"/>
                </div>
                <div class="hidden md:block">
                    <x-ui.loaders.skeleton.table-stripe :columns="6" :rows="6"/>
                </div>
            </div>
        @elseif($tab === 'report')
            <div class="flex flex-col gap-4">
                <div class="flex flex-col gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm md:p-6">
                    <x-ui.loaders.skeleton.bar width="w-1/2" height="h-5"/>
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
                    <x-ui.loaders.skeleton.bar width="w-2/3" height="h-3" class="max-md:hidden"/>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-32" height="h-9" class="!rounded-xl max-md:hidden"/>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                <div class="max-lg:order-2 flex flex-col gap-3">
                    <div class="flex flex-col gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm md:p-6">
                        <x-ui.loaders.skeleton.bar width="w-1/2" height="h-5"/>
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
                        <x-ui.loaders.skeleton.bar width="w-2/3" height="h-3" class="max-md:hidden"/>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
                        <x-ui.loaders.skeleton.bar width="w-32" height="h-9" class="!rounded-xl max-md:hidden"/>
                    </div>
                </div>
                <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                    @for($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                    @endfor
                </div>
            </div>
        @endif
    </div>
</div>

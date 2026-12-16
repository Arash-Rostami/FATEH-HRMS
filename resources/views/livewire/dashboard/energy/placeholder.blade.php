<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade" role="status" aria-label="در حال بارگذاری پرسشنامه انرژی">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="energy" title="پرسشنامه انرژی">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-7" class="max-md:hidden"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="mx-auto w-full max-w-2xl md:px-4">
            <div class="overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                <div class="flex items-center gap-3 px-5 py-4">
                    <x-ui.loaders.skeleton.bar width="w-9" height="h-9" class="!rounded-xl shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-3"/>
                    <div class="ms-auto flex items-center gap-1.5">
                        <x-ui.loaders.skeleton.bar width="w-6" height="h-1.5" class="!rounded-full"/>
                        @for ($i = 0; $i < 3; $i++)
                            <x-ui.loaders.skeleton.bar width="w-2" height="h-1.5" class="!rounded-full"/>
                        @endfor
                    </div>
                </div>
                <div class="flex flex-col gap-2 px-5 pb-4">
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-3.5"/>
                    <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3.5"/>
                </div>
                <div class="flex flex-col gap-2.5 p-4">
                    @for ($i = 0; $i < 5; $i++)
                        <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3.5">
                            <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="mt-0.5 shrink-0"/>
                            <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                                <x-ui.loaders.skeleton.bar :width="['w-full', 'w-11/12', 'w-4/5', 'w-3/4', 'w-2/5'][$i]" height="h-3.5"/>
                                <x-ui.loaders.skeleton.bar width="w-3/5" height="h-3.5" class="md:hidden"/>
                            </div>
                        </div>
                    @endfor
                </div>
                <div class="flex flex-col items-center gap-3 px-4 pb-4">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <div class="flex w-full items-center justify-center gap-3 sm:w-auto">
                        <x-ui.loaders.skeleton.bar width="w-28" height="h-11" class="!rounded-xl"/>
                        <x-ui.loaders.skeleton.bar width="w-28" height="h-11" class="!rounded-xl"/>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

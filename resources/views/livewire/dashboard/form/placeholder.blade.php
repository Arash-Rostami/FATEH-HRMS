<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" role="status" aria-label="در حال بارگذاری فرم‌ها">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="fact_check" title="فرم‌ها">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="flex flex-col md:flex-row gap-4">
            <aside class="w-full md:w-80 shrink-0">
                <x-ui.forms.card class="!p-3 flex flex-col gap-2">
                    @for($i = 0; $i < 4; $i++)
                        <div class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-4">
                            <x-ui.loaders.skeleton.bar width="w-4/5" height="h-4"/>
                            <x-ui.loaders.skeleton.bar width="w-2/5" height="h-3" class="mt-2"/>
                        </div>
                    @endfor
                </x-ui.forms.card>
            </aside>

            <main class="flex-1 min-w-0 max-md:hidden">
                <div class="flex min-h-[480px] flex-col items-center justify-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-24"/>
                    <x-ui.loaders.skeleton.bar width="w-48" height="h-4"/>
                </div>
            </main>
        </div>
    </div>
</div>

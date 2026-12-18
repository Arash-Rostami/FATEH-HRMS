<div
    dir="rtl"
    role="region"
    aria-label="در حال بارگذاری گروه‌ها"
    class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden">

    <div class="max-w-[88rem] shell-full mx-auto page-wrapper h-full flex flex-col">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="campaign" title="گروه‌ها">
            <x-slot:actions>
                @unless(tenantOff('contact'))
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-8" class="max-sm:!w-8"/>
                @endunless
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-[10.5rem]" height="h-8" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>
        </div>

        <div class="chat-widget flex-1 min-h-0">
            <aside class="flex w-full md:w-[320px] lg:w-[360px] shrink-0 flex-col min-h-0 bg-[var(--md-sys-color-surface)] border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">
                <div class="flex shrink-0 flex-col gap-3 px-4 pt-4 pb-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="shrink-0"/>
                            <div class="flex flex-col gap-1.5">
                                <x-ui.loaders.skeleton.bar width="w-16" height="h-3.5"/>
                                <x-ui.loaders.skeleton.bar width="w-24" height="h-2.5"/>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <x-ui.loaders.skeleton.bar width="w-6" height="h-6"/>
                            <x-ui.loaders.skeleton.bar width="w-6" height="h-6" class="md:hidden"/>
                        </div>
                    </div>
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10"/>
                </div>
                <div class="h-px mx-4 shrink-0 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]"></div>
                <div class="flex shrink-0 items-center gap-1.5 px-4 pt-2.5 pb-2">
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-6"/>
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
                    <div class="ms-auto flex items-center gap-1.5">
                        <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                        <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    </div>
                </div>
                <div class="flex min-h-0 flex-col overflow-hidden">
                    @for($i = 0; $i < 6; $i++)
                        <div @class(['max-md:hidden' => $i > 3])>
                            <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                        </div>
                    @endfor
                </div>
            </aside>

            <main class="relative hidden md:flex flex-1 min-h-0 flex-col items-center justify-center gap-6 bg-[var(--md-sys-color-background)] px-8">
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="absolute top-3 left-3"/>
                <x-ui.loaders.skeleton.bar width="w-28" height="h-28" class="!rounded-xl"/>
                <div class="flex flex-col items-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-48" height="h-5"/>
                    <x-ui.loaders.skeleton.bar width="w-64" height="h-3"/>
                </div>
                <div class="mt-6 grid w-full max-w-md grid-cols-2 gap-2.5 rounded-2xl bg-[var(--md-sys-color-surface)] p-2 shadow-sm">
                    @for($i = 0; $i < 2; $i++)
                        <div class="flex items-center gap-3 rounded-xl p-2.5">
                            <x-ui.loaders.skeleton.bar width="w-9" height="h-9" class="shrink-0"/>
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <x-ui.loaders.skeleton.bar width="w-14 max-w-full" height="h-3"/>
                                <x-ui.loaders.skeleton.bar width="w-8 max-w-full" height="h-4"/>
                            </div>
                        </div>
                    @endfor
                </div>
            </main>
        </div>
    </div>
</div>

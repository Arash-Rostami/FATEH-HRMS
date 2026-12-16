<div
    dir="rtl"
    role="region"
    aria-label="در حال بارگذاری مخاطبین"
    class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade">

    <div class="max-w-[88rem] mx-auto page-wrapper h-full flex flex-col">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="perm_contact_calendar" title="مخاطبین (پیام‌رسان)">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="!rounded-xl"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-36" height="h-8" class="!rounded-xl"/>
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
            <aside class="flex w-full md:w-[320px] lg:w-[360px] shrink-0 flex-col min-h-0 bg-[var(--md-sys-color-surface)]">
                <div class="flex shrink-0 flex-col gap-3 px-4 pt-4 pb-3">
                    <div class="flex items-center gap-2.5">
                        <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="shrink-0"/>
                        <div class="flex flex-col gap-1.5">
                            <x-ui.loaders.skeleton.bar width="w-16" height="h-3.5"/>
                            <x-ui.loaders.skeleton.bar width="w-24" height="h-2.5"/>
                        </div>
                    </div>
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10"/>
                </div>
                <div class="flex min-h-0 flex-col overflow-hidden">
                    @for($i = 0; $i < 6; $i++)
                        <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                    @endfor
                </div>
            </aside>

            <main class="hidden md:flex flex-1 min-h-0 items-center justify-center bg-[var(--md-sys-color-background)]">
                <div class="flex flex-col items-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-16" class="!rounded-2xl"/>
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-64" height="h-3"/>
                </div>
            </main>
        </div>
    </div>
</div>

<div dir="rtl" x-data="media()" x-on:keydown.escape.window="onEscape($event)" class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative pt-2 pb-4 md:pb-8 overflow-hidden" role="status" aria-label="در حال بارگذاری رسانه">
    <div class="max-w-[88rem] shell-full mx-auto page-wrapper h-full flex flex-col">
        <div class="chat-widget flex-1 min-h-0 flex flex-col">
            <div class="flex min-h-0 flex-1 overflow-hidden">
                <aside class="flex w-full md:w-[320px] lg:w-[360px] shrink-0 flex-col bg-[var(--md-sys-color-surface)] border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">
                    <div class="flex flex-col gap-3 px-4 pt-4 pb-3">
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-10"/>
                    </div>
                    @for($i = 0; $i < 6; $i++)
                        <div @class(['max-md:hidden' => $i > 3])>
                            <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                        </div>
                    @endfor
                </aside>
                <main class="hidden md:flex flex-1 items-center justify-center bg-[var(--md-sys-color-background)]">
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                </main>
            </div>
            <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="!rounded-none"/>
        </div>
    </div>
</div>

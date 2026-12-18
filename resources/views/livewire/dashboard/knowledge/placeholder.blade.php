<div dir="rtl" class="w-full h-full px-4 py-4 md:px-6 md:py-8" role="status" aria-label="در حال بارگذاری دانش سازمانی">
    <div class="max-w-[88rem] shell-full mx-auto">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="video_library" :title="request()->query('tab') === 'media' ? 'رسانه' : 'کتابخانه (گزارشات)'" :short="request()->query('tab') === 'media' ? 'رسانه' : 'کتابخانه'">
            <x-slot:actions>
                @if(request()->query('tab') === 'media')
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                @endif
                @unless(tenantOff('ai-report'))
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                @endunless
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>
        </div>

        @if(request()->query('tab') === 'media')
            <div class="chat-widget mt-4 flex h-[calc(100dvh-160px)] md:h-[max(520px,calc(100dvh-180px))] flex-col">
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
        @else
            @include('livewire.dashboard.knowledge.reports.placeholder')
        @endif
    </div>
</div>

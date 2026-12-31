@props(['label', 'icon', 'title', 'listTitle', 'create' => false, 'toggle' => false, 'steps', 'tabs' => null])

<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" role="status" aria-label="{{ $label }}">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title :icon="$icon" :title="$title">
            <x-slot:actions>
                {{ $tabs }}
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="flex flex-col md:flex-row gap-4">
            <aside class="w-full md:w-80 shrink-0">
                <x-ui.forms.card class="!p-0 gap-0 overflow-hidden max-md:max-h-[calc(100dvh-7rem)] md:h-[calc(130vh-6rem)] flex flex-col">
                    <div class="flex flex-col gap-3 p-3">
                        <x-ui.title icon="format_list_bulleted" :title="$listTitle">
                            <x-slot:actions>
                                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
                            </x-slot:actions>
                        </x-ui.title>
                        @if($create || $toggle)
                            <div class="flex items-center gap-2 md:contents">
                                @if($create)
                                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10" class="!rounded-xl flex-1 md:flex-none"/>
                                @endif
                                @if($toggle)
                                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10" class="!rounded-xl flex-1 md:flex-none"/>
                                @endif
                            </div>
                        @endif
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-10" class="mx-auto max-w-md !rounded-xl"/>
                    </div>
                    <div class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto p-3">
                        @for($i = 0; $i < 5; $i++)
                            <div @class(['rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-4', 'max-md:hidden' => $i > 2])>
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <x-ui.loaders.skeleton.bar width="w-16" height="h-3"/>
                                    <x-ui.loaders.skeleton.bar width="w-14" height="h-5"/>
                                </div>
                                <x-ui.loaders.skeleton.bar width="w-4/5" height="h-4"/>
                                <x-ui.loaders.skeleton.bar width="w-3/5" height="h-3" class="mt-2"/>
                            </div>
                        @endfor
                    </div>
                </x-ui.forms.card>
            </aside>

            <main class="min-w-0 flex-1">
                <div class="flex h-full min-h-[480px] flex-col items-center justify-center rounded-2xl bg-[var(--md-sys-color-surface)] p-8 shadow-sm md:p-12">
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-24" class="mb-4"/>
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-56" height="h-3" class="mt-2"/>
                    @if($create)
                        <x-ui.loaders.skeleton.bar width="w-36" height="h-10" class="mt-6 !rounded-xl"/>
                    @endif
                    <div class="mt-10 flex w-full items-center justify-center gap-2">
                        <x-ui.loaders.skeleton.bar width="w-6" height="h-6" class="shrink-0"/>
                        <x-ui.loaders.skeleton.bar width="w-28" height="h-4"/>
                    </div>
                    <div class="mt-4 flex w-full items-stretch justify-center gap-2 overflow-hidden">
                        @for($i = 0; $i < $steps; $i++)
                            <x-ui.loaders.skeleton.bar width="w-16 md:flex-1 md:min-w-0" height="h-16 md:h-28" @class(['shrink-0 md:shrink !rounded-xl', 'max-md:hidden' => $i > 2])/>
                        @endfor
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>

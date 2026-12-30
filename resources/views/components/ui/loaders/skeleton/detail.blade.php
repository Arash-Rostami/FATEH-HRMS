@props(['label'])

<div role="status" aria-label="{{ $label }}">
    <div class="h-full min-h-[480px] overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
        <div class="p-5 md:p-6">
            <x-ui.loaders.skeleton.bar width="w-24" height="h-3" class="mb-3"/>
            <div class="flex items-start gap-4">
                <x-ui.loaders.skeleton.bar width="w-12" height="h-12" class="shrink-0 !rounded-xl"/>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <x-ui.loaders.skeleton.bar width="w-2/3" height="h-5"/>
                    <x-ui.loaders.skeleton.bar width="w-1/2" height="h-3"/>
                    <div class="mt-1 flex items-center gap-1.5">
                        <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
                        <x-ui.loaders.skeleton.bar width="w-14" height="h-6"/>
                    </div>
                </div>
            </div>
            <div class="mt-5 grid grid-cols-3 gap-2">
                @for($i = 0; $i < 3; $i++)
                    <div class="flex flex-col items-center gap-1 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] py-2 md:flex-row md:justify-center md:gap-2">
                        <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                        <x-ui.loaders.skeleton.bar width="w-6" height="h-4"/>
                    </div>
                @endfor
            </div>
        </div>
        <div class="flex flex-col gap-3 px-5 pb-5 md:px-6 md:pb-6">
            <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
            <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
            <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3" class="max-md:hidden"/>
        </div>
    </div>
</div>

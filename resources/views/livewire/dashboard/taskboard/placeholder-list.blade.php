<div class="flex flex-col gap-3 pt-2 {{ $class ?? '' }}">
    @for($g = 0; $g < 3; $g++)
        <div class="overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
            <div class="flex items-center gap-3 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                <x-ui.loaders.skeleton.bar width="w-32" height="h-4"/>
                <x-ui.loaders.skeleton.bar width="w-56" height="h-3" class="ms-auto max-md:hidden"/>
            </div>
            @for($r = 0; $r < 3; $r++)
                <div class="flex items-center gap-3 border-t border-[var(--md-sys-color-outline-variant)]/40 px-4 py-3.5">
                    <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                    <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                    <div class="flex w-1/4 flex-col gap-1.5">
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-3.5"/>
                        <x-ui.loaders.skeleton.bar width="w-1/2" height="h-2.5"/>
                    </div>
                    <x-ui.loaders.skeleton.bar width="w-20" height="h-6" class="max-md:hidden"/>
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-6" class="max-md:hidden"/>
                    <x-ui.loaders.skeleton.bar width="w-7 ms-auto" height="h-7"/>
                </div>
            @endfor
        </div>
    @endfor
</div>

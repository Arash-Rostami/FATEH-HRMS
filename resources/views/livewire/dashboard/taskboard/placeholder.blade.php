@php($view = in_array($view ?? 'card', ['card', 'list', 'table', 'timeline'], true) ? ($view ?? 'card') : 'card')

<div dir="rtl"
     x-data="taskboard()"
     @keydown.escape.window="onEscape($event)"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['deleteTask' => true, 'bulkDelete' => false]) }}"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto container-scrollbar custom-scrollbar"
     role="status" aria-label="در حال بارگذاری برد وظایف">
    <div class="max-w-[88rem] shell-full mx-auto page-wrapper">
        <x-ui.title icon="dashboard" title="برد وظایف">
            <x-slot:actions>
                @unless(tenantOff('projects'))
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                @endunless
                @unless(tenantOff('tasksheet'))
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                @endunless
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-[8.25rem]" height="h-9" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="mb-3 flex items-center justify-between gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-4 sm:p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <x-ui.loaders.skeleton.bar width="w-10" height="h-10"/>
                <div class="flex flex-col gap-1.5">
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-32" height="h-3"/>
                </div>
            </div>
            <x-ui.loaders.skeleton.bar width="w-6" height="h-6"/>
        </div>

        @if($view === 'list')
            @include('livewire.dashboard.taskboard.placeholder-list')
        @elseif($view === 'table')
            <div class="flex flex-col gap-3 pt-2">
                <div class="flex items-center justify-end gap-2">
                    @for($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="{{ $i > 1 ? 'max-md:hidden' : '' }}"/>
                    @endfor
                </div>
                <x-ui.loaders.skeleton.bar width="w-full" height="h-2"/>
                <div class="md:hidden">
                    <x-ui.loaders.skeleton.table-stripe :columns="3" :rows="6"/>
                </div>
                <div class="hidden md:block">
                    <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="8"/>
                </div>
            </div>
        @elseif($view === 'timeline')
            <div class="flex flex-col gap-3 pt-2">
                <div class="flex items-center justify-between">
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-9" height="h-9"/>
                </div>
                <div class="overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                    <div class="flex items-center gap-2 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                        <x-ui.loaders.skeleton.bar width="w-1/4" height="h-3"/>
                        <x-ui.loaders.skeleton.bar width="flex-1" height="h-3"/>
                    </div>
                    @for($r = 0; $r < 8; $r++)
                        <div class="flex items-center gap-2 border-t border-[var(--md-sys-color-outline-variant)]/20 px-4 py-3.5">
                            <div class="w-1/4"><x-ui.loaders.skeleton.bar width="w-3/4" height="h-3.5"/></div>
                            <div class="flex flex-1 {{ ['justify-start', 'justify-center', 'justify-end'][$r % 3] }}">
                                <x-ui.loaders.skeleton.bar width="w-1/3" height="h-4"/>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        @else
            <div class="md:hidden pt-2">
                <x-ui.loaders.skeleton.column-stack :cards="3" class="!w-full"/>
            </div>
            <div class="hidden md:flex flex-1 min-h-0 items-start gap-4 overflow-x-auto pb-2 pt-2">
                @for($i = 0; $i < 4; $i++)
                    <div class="md:w-1/3 md:flex-1 md:min-w-0 md:max-w-md">
                        <x-ui.loaders.skeleton.column-stack :cards="3" class="!w-full"/>
                    </div>
                @endfor
            </div>
        @endif
    </div>
</div>

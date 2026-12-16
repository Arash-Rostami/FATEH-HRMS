@php
    $view = in_array($view ?? '', ['card', 'list'], true) ? $view : 'list';
@endphp
<div class="animate-fade" x-data @project-kanban-refresh.window="$wire.loadKanbanBoard()" role="status" aria-label="در حال بارگذاری برد وظایف">
    <div class="mb-3 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 sm:p-5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="rounded-xl shrink-0"/>
            <div class="flex flex-col gap-2 flex-1">
                <x-ui.loaders.skeleton.bar width="w-24" height="h-3.5"/>
                <x-ui.loaders.skeleton.bar width="w-40" height="h-2.5"/>
            </div>
        </div>
        <x-ui.loaders.skeleton.bar width="w-5" height="h-5" class="shrink-0"/>
    </div>

    @if($view !== 'card')
        @include('livewire.dashboard.taskboard.placeholder-list', ['class' => $view === 'list' ? '' : 'md:hidden'])
    @endif

    @if($view !== 'list')
        <div class="w-full overflow-x-auto items-start gap-3 md:gap-4 pb-4 {{ $view === 'card' ? 'flex' : 'hidden md:flex' }}">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.column-stack :cards="3"/>
            @endfor
        </div>
    @endif
</div>

<x-ui.hover-popover alignment="top-full left-0 mt-2 origin-top-left" width="w-56" surface="tertiary">
    <x-slot:trigger>
        <span class="relative inline-flex items-center justify-center w-6 h-6 rounded-lg text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[15px]">archive</span>
            <span class="absolute -top-2 -left-2 inline-flex items-center justify-center rounded-lg bg-[var(--md-sys-color-tertiary)] px-2 py-0.5 text-[10px] font-bold whitespace-nowrap text-[var(--md-sys-color-on-tertiary)]">{{ convertToPersian($this->archivedCount > 99 ? '99+' : $this->archivedCount) }}</span>
        </span>
    </x-slot:trigger>
    <x-slot:body>
        <div class="p-3 text-[11.5px] leading-6">
            <p class="font-bold mb-1">{{ convertToPersian($this->archivedCount) }} وظیفهٔ آرشیو‌شده</p>
            <p>وظایف انجام‌شده و تأییدشدهٔ این پروژه که مدتی از تأییدشان گذشته، خودکار شبانه آرشیو و از این برد پنهان می‌شوند — چیزی حذف نمی‌شود. فقط ایجادکنندهٔ هر وظیفه می‌تواند آن را از آرشیو خارج کند</p>
            @if($this->archivedCount > 0)
                <x-ui.buttons.form variant="tonal" size="sm" icon="unarchive" class="mt-2" @click="$dispatch('open-modal', { name: 'kanban-archive-{{ $activeProjectId }}' }); $wire.$set('showArchive', true)">مشاهده و بازگردانی</x-ui.buttons.form>
            @endif
        </div>
    </x-slot:body>
</x-ui.hover-popover>

<x-ui.modals.dialog name="kanban-archive-{{ $activeProjectId }}" title="وظایف آرشیوشده">
    <div class="max-h-80 overflow-y-auto custom-scrollbar divide-y divide-[var(--md-sys-color-outline-variant)]/30">
        @forelse($showArchive ? $this->archivedTasks : [] as $item)
            <div wire:key="kanban-archive-{{ $item['id'] }}" class="flex items-center justify-between gap-2 py-2.5 text-xs">
                <div class="min-w-0">
                    <p class="truncate font-medium text-[var(--md-sys-color-on-surface)]" dir="auto">{{ $item['title'] }}</p>
                    <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $item['archived_at'] }}</p>
                </div>
                @if($item['can_restore'])
                    <x-ui.buttons.form variant="tonal" size="sm" icon="unarchive" wire:click="unarchiveTask({{ $item['id'] }})">بازگردانی</x-ui.buttons.form>
                @endif
            </div>
        @empty
            @if($showArchive)
                <div wire:key="kanban-archive-empty" class="contents">
                    <x-ui.empty icon="archive" title="وظیفه‌ای آرشیو نشده است" variant="list"/>
                </div>
            @else
                <div wire:key="kanban-archive-loading" class="contents">
                    <x-ui.loaders.skeleton.bar height="h-24"/>
                </div>
            @endif
        @endforelse
    </div>
</x-ui.modals.dialog>

<div dir="rtl"
     x-data="taskboard()"
     @keydown.escape.window="onEscape($event)"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['deleteTask' => true, 'bulkDelete' => false]) }}"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade container-scrollbar custom-scrollbar">

    <x-ui.modals.max-backdrop state="maximizedColumn" close="toggleMaximize(null)"/>

    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title
            icon="dashboard"
            title="برد وظایف"
            :count="array_sum($totalCount)"
            countLabel="وظیفه">
            <x-slot:actions>
                <x-ui.buttons.module-links :tabs="[
                    ['id' => 'projects', 'icon' => 'workspaces', 'label' => 'پروژه‌ها', 'route' => route('projects')],
                    ['id' => 'tasksheet', 'icon' => 'assignment_turned_in', 'label' => 'تسک‌شیت', 'route' => route('tasksheet'), 'blank' => true],
                ]"/>
                <x-ui.buttons.title-more guide="taskboard">
                    <x-slot:actions>
                        <x-ui.buttons.view-toggle :modes="$presenter->viewModes()" state="$wire.viewMode" action="setViewMode" :responsive="true" module="taskboard"/>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'taskboard-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            aria-label="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'taskboard-legend' })"
                            title="راهنمای برد وظایف"
                            aria-label="راهنمای برد وظایف"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        @php $allowedViews = collect($presenter->viewModes())->reject(fn($vm) => tenantOff('taskboard:' . $vm['value'])); @endphp
                        @if($allowedViews->count() > 1)
                            @foreach($allowedViews as $vm)
                                <x-ui.modals.menu-row wire:key="taskboard-view-menu-{{ $vm['value'] }}" :icon="$vm['icon']" :label="$vm['title']" role="menuitemradio"
                                                      checked="$wire.viewMode === '{{ $vm['value'] }}'"
                                                      click="open = false; if ($wire.viewMode !== '{{ $vm['value'] }}') { $wire.viewMode = '{{ $vm['value'] }}'; $wire.setViewMode('{{ $vm['value'] }}') }"/>
                            @endforeach
                        @endif
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'taskboard-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای برد وظایف" click="open = false; $dispatch('open-modal', { name: 'taskboard-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="taskboard-badge-legend"
            :items="[\App\Services\Menu\BadgeLegendCatalog::get('tasks-controller')]"
        />

        <x-ui.modals.dialog name="taskboard-legend" title="راهنمای برد وظایف">
            @include('livewire.dashboard.taskboard.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        @include('livewire.dashboard.taskboard.tools')


        @if($viewMode === 'card')
            <div
                wire:key="taskboard-view-card"
                wire:loading.remove wire:target="setViewMode"
                class="spotlight-strip flex flex-row flex-1 min-h-0 items-start overflow-x-auto gap-3 md:gap-4 pb-2 pt-2 snap-x snap-mandatory md:snap-none scroll-px-4 md:scroll-px-0"
                :class="{ 'is-spotlight-on': spotlightColumn }">
                @foreach($columns as $column)
                    <div
                        class="spotlight-item snap-center shrink-0 w-full sm:w-[calc(100%-2rem)] md:w-1/3 md:flex-1 min-w-[280px] sm:min-w-[320px] md:min-w-0 max-w-full md:max-w-md"
                        :class="{ 'is-spotlight': spotlightColumn === @js($column) }">
                        @include('livewire.dashboard.taskboard.column', ['column' => $column, 'colIndex' => $loop->index + 1, 'colTotal' => count($columns)])
                    </div>
                @endforeach
            </div>
        @elseif($viewMode === 'list')
            <div wire:key="taskboard-view-list" wire:loading.remove wire:target="setViewMode" class="contents">
                @include('livewire.dashboard.taskboard.list')
            </div>
        @elseif($viewMode === 'table')
            <div wire:key="taskboard-view-table" wire:loading.remove wire:target="setViewMode" class="flex flex-col gap-3 pt-2">
                @include('livewire.dashboard.taskboard.table')
            </div>
        @elseif($viewMode === 'timeline')
            <div wire:key="taskboard-view-timeline" wire:loading.remove wire:target="setViewMode" class="contents">
                @include('livewire.dashboard.taskboard.timeline')
            </div>
        @endif

        <div wire:key="taskboard-view-skeleton" wire:loading.flex wire:target="setViewMode" class="flex-col gap-2 pt-2" role="status" aria-label="در حال بارگذاری...">
            <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="6"/>
        </div>
    </div>

    @include('livewire.dashboard.taskboard.form')

    @include('livewire.dashboard.taskboard.bulk-bar')
</div>


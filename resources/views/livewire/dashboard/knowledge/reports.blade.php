<div class="animate-fade w-full max-w-[88rem] mx-auto flex flex-col"
     dir="rtl"
     x-data="report()"
     x-on:open-knowledge-report="openReport($event.detail.report)"
     wire:ignore.self>

    <template x-teleport="#knowledge-header-tools">
        @include('livewire.dashboard.knowledge.reports.header-tools')
    </template>
    <template x-teleport="#knowledge-header-tools-menu">
        @include('livewire.dashboard.knowledge.reports.header-menu')
    </template>
    <template x-teleport="#knowledge-header-count">
        <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
            {{ convertToPersian($this->totalReports) }} گزارش
        </span>
    </template>

    <x-dashboard.modal.badge-legend
        name="reports-badge-legend"
        :items="[\App\Services\Menu\BadgeLegendCatalog::get('reports-controller')]"
    />

    <x-ui.modals.dialog name="reports-legend" title="راهنمای گزارش‌ها">
        @include('livewire.dashboard.knowledge.reports.legend')
    </x-ui.modals.dialog>

    @include('components.dashboard.header.focus-chip')

    <div x-show="onlySaved" x-cloak class="focus-chip !static !transform-none !z-auto w-fit mx-auto mb-2 md:!hidden" dir="rtl" role="status">
        <span class="material-symbols-rounded focus-chip__icon" aria-hidden="true">bookmark</span>
        <span class="focus-chip__text">فقط نشان‌شده‌ها</span>
        <button type="button" class="focus-chip__close" x-on:click="onlySaved = false" title="پاک‌کردن فیلتر" aria-label="بستن">
            <span class="material-symbols-rounded">close</span>
        </button>
    </div>


    @include('livewire.dashboard.knowledge.reports.navigations')

    <div x-show="effectiveView === 'card'"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="w-full hidden md:block relative md:px-12"
         style="height: clamp(420px, calc(100svh - 200px), 800px);">

        <x-ui.saved-empty scope="report"/>

        <x-ui.buttons.rail-arrows position="plate" />

        @include('livewire.dashboard.knowledge.reports.cards')

    </div>

    <div x-show="effectiveView === 'list'"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="w-full md:px-12 pb-8">

        <x-ui.saved-empty scope="report"/>

        <x-ui.tools-panel x-show="recent.length" x-cloak icon="history" title="گزارش‌های اخیر" tone="tertiary" class="mb-6">
            <x-slot:actions>
                <x-ui.buttons.form type="button" variant="ghost" size="sm" icon="delete_sweep" x-on:click="clearRecent()">پاک کردن</x-ui.buttons.form>
            </x-slot:actions>
            <div class="flex overflow-x-auto gap-3 pb-2 scrollbar-hide">
                <template x-for="item in recent" :key="item.id">
                        <button @click="openRecent(item)" type="button"
                                class="snap-start shrink-0 w-32 group group/rc cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)] rounded-xl">
                            <div class="relative overflow-hidden w-full rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-3 py-3 flex flex-col items-center gap-2 shadow-sm transition-all duration-300 group-hover/rc:-translate-y-0.5">
                                <x-ui.card-bar/>
                                <img :src="item.payload.thumbnail" :alt="item.payload.title" class="h-7 w-7 rounded-lg object-cover">
                                <span :title="item.payload.title"
                                      class="text-xs font-medium text-[var(--md-sys-color-on-surface)] line-clamp-1 text-center w-full"
                                      x-text="item.payload.title"></span>
                            </div>
                        </button>
                    </template>
            </div>
        </x-ui.tools-panel>

        @include('livewire.dashboard.knowledge.reports.list')
    </div>

    @include('livewire.dashboard.knowledge.reports.modal')
</div>

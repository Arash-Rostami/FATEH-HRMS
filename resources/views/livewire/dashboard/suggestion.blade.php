@use('App\Services\Menu\BadgeLegendCatalog')

<div dir="rtl"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page"
    >

    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title
            icon="lightbulb"
            title="پیشنهادات"
            count="{{  $this->suggestions->total() }}"
        >
            <x-slot:actions>
                <x-ui.buttons.title-more guide="suggestion">
                    <x-slot:actions>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'suggestion-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'suggestion-legend' })"
                            title="راهنمای پیشنهادات"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'suggestion-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای پیشنهادات" click="open = false; $dispatch('open-modal', { name: 'suggestion-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="suggestion-badge-legend"
            :items="[BadgeLegendCatalog::get('suggestion-controller')]"
        />

        <x-ui.modals.dialog name="suggestion-legend" title="راهنمای پیشنهادات">
            @include('livewire.dashboard.suggestion.legend')
        </x-ui.modals.dialog>

        @include('livewire.dashboard.suggestion.leaderboard')

        @include('components.dashboard.header.focus-chip')


            <div class="flex flex-col md:flex-row gap-4">
                <aside class="w-full md:w-80 shrink-0">

                    @include('livewire.dashboard.suggestion.list')

                </aside>

                <main class="flex-1 min-w-0">

                    <div wire:loading.flex wire:target="openCreate" class="h-full min-h-[480px] flex-col rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm md:p-6">
                        <div class="flex items-start gap-4">
                            <x-ui.loaders.skeleton.bar width="w-12" height="h-12" class="shrink-0 !rounded-xl"/>
                            <div class="flex min-w-0 flex-1 flex-col gap-2">
                                <x-ui.loaders.skeleton.bar width="w-40" height="h-5"/>
                                <x-ui.loaders.skeleton.bar width="w-56" height="h-3" class="max-md:hidden"/>
                            </div>
                        </div>
                    </div>

                    <div wire:loading.remove wire:target="openCreate">
                    @includeWhen($panel === 'empty', 'livewire.dashboard.suggestion.empty')

                    @includeWhen($panel === 'create', 'livewire.dashboard.suggestion.create')

                    @if($panel === 'detail' && $selectedId)
                        <livewire:dashboard.suggestion.detail
                            wire:key="detail-{{ $selectedId }}"
                            :suggestion-id="$selectedId"
                        />
                    @endif
                    </div>
                </main>
            </div>
    </div>
</div>

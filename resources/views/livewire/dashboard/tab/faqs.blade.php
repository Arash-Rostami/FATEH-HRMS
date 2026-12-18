<div
    x-data="faq"
    wire:ignore.self
    @record-focus.window="if ($event.detail.type === 'faqs') { active = $event.detail.id; view = '{{ tenantOff('faq:card') ? 'list' : 'card' }}' }"

    class="animate-fade-page relative w-full max-w-[88rem] mx-auto flex flex-col"
    dir="rtl"
>

    <div class="pb-0 shrink-0">
        <x-ui.title icon="help" title="پرسش‌های متداول" short="پرسش‌ها" :count="$this->totalFaqs" countLabel="پرسش">
            <x-slot:actions>
                <x-ui.buttons.module-links :tabs="[
                    ['id' => 'media', 'icon' => 'video_library', 'label' => 'رسانه', 'condition' => !tenantOff('knowledge:media'), 'route' => route('knowledge', ['tab' => 'media'])],
                ]"/>
                <x-ui.buttons.title-more guide="faq">
                <x-slot:actions>
                <x-ui.buttons.view-toggle module="faq"/>
                <x-ui.buttons.icon-toggle state="onlySaved" icon="bookmark" title="فقط نشان‌شده‌ها" class="!flex"/>
                <button
                    type="button"
                    @click="$dispatch('open-modal', { name: 'faqs-legend' })"
                    title="راهنمای پرسش‌های متداول"
                    class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                >
                    <span class="material-symbols-rounded text-lg">help</span>
                </button>
                </x-slot:actions>
                <x-slot:menu>
                    @unless(tenantOff('knowledge:media'))
                        <div wire:key="faqs-menu-links" class="hidden" data-declutter-menu-links>
                            <x-ui.modals.menu-row icon="video_library" label="رسانه" :href="route('knowledge', ['tab' => 'media'])" wire:navigate/>
                        </div>
                    @endunless
                    <div x-on:click.stop>
                        @unless(tenantOff('faq:card') || tenantOff('faq:list'))
                            <div class="max-md:hidden">
                            <x-ui.modals.menu-row icon="grid_view" label="نمای کارتی" role="menuitemradio" checked="view === 'card'" click="if (view !== 'card') { view = 'card'; $wire.toggleView('card') }"/>
                            <x-ui.modals.menu-row icon="view_list" label="نمای فهرستی" role="menuitemradio" checked="view === 'list'" click="if (view !== 'list') { view = 'list'; $wire.toggleView('list') }"/>
                            </div>
                        @endunless
                        <x-ui.modals.menu-row icon="bookmark" label="فقط نشان‌شده‌ها" checked="onlySaved" click="onlySaved = !onlySaved"/>
                    </div>
                    <x-ui.modals.menu-row icon="help" label="راهنمای پرسش‌های متداول" click="open = false; $dispatch('open-modal', { name: 'faqs-legend' })"/>
                </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-ui.modals.dialog name="faqs-legend" title="راهنمای پرسش‌های متداول">
            @include('livewire.dashboard.tab.faqs.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')
    </div>

    @include('livewire.dashboard.tab.faqs.filters')

    @island(name: 'faqs', always: true)
    @php
        $presenter = new \App\Livewire\Dashboard\Tab\Presentation\FaqPresenter();
    @endphp

    <div
        class="py-4 md:py-8 relative bg-[var(--md-sys-color-surface-container-lowest)]">
        <div wire:loading.delay
             class="absolute inset-0 bg-[var(--md-sys-color-surface-container-lowest)]/50 z-50 flex items-start justify-center">
            <div class="sticky top-[40vh]">
                <x-ui.loaders.spin-badge text="در حال فیلتر کردن..."/>
            </div>
        </div>

        <x-ui.saved-empty scope="faq"/>

        @unless(tenantOff('faq:card'))
            <div wire:key="faq-view-card" x-show="view === 'card'" x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="max-md:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
                @forelse($this->faqs as $faq)
                    @include('livewire.dashboard.tab.faqs.cards')
                @empty
                    <div wire:key="faq-empty" class="col-span-full">
                        @include('livewire.dashboard.tab.faqs.empty')
                    </div>
                @endforelse
            </div>
        @endunless

        <div wire:key="faq-view-list" x-show="view === 'list'"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="max-md:!block space-y-3 {{ tenantOff('faq:list') ? 'md:hidden' : '' }}">
            @include('livewire.dashboard.tab.faqs.list')
        </div>

        @if($this->faqs->hasMorePages())
            <x-ui.buttons.load-more page wire:key="faq-load-more" x-show="!onlySaved || !$store.pinned.isEmpty('faq')" action="loadMore" wire:island="faqs" />
        @endif
    </div>
    @endisland
</div>

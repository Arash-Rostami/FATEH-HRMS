<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 lg:px-8 animate-fade">
    <div class="max-w-[88rem] mx-auto">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="video_library" :title="$activeTab === 'media' ? 'رسانه' : 'کتابخانه (گزارشات)'">
            <x-slot:actions>
                <div class="hidden md:flex">
                    <x-ui.buttons.module-links :active="$activeTab" :tabs="[
                        ['id' => 'reports', 'label' => 'کتابخانه', 'icon' => 'menu_book', 'route' => route('knowledge', ['tab' => 'reports'])],
                        ['id' => 'media', 'label' => 'رسانه', 'icon' => 'video_library', 'condition' => $activeTab !== 'reports' && !tenantOff('knowledge:media'), 'route' => route('knowledge', ['tab' => 'media'])],
                        ['id' => 'ai-report', 'label' => 'گزارش ساز هوشمند', 'icon' => 'article', 'condition' => !tenantOff('ai-report'), 'route' => route('ai-report')],
                    ]"/>
                </div>
                <x-ui.buttons.title-more id="knowledge-header-tools-menu" wire:ignore>
                    <x-slot:actions>
                        <div id="knowledge-header-tools" wire:ignore></div>
                    </x-slot:actions>
                </x-ui.buttons.title-more>
                <div id="knowledge-header-count" wire:ignore class="flex items-center max-md:hidden"></div>
            </x-slot:actions>
        </x-ui.title>
        </div>

        @if($activeTab === 'reports')
            <div wire:key="knowledge-reports-pane" class="w-full">
                <livewire:dashboard.knowledge.reports wire:key="knowledge-reports" :open="$open"/>
            </div>
        @elseif($activeTab === 'media')
            <div wire:key="knowledge-library-pane" class="w-full">
                <livewire:dashboard.knowledge.library wire:key="knowledge-library" :open="$open"/>
            </div>
        @endif
    </div>
</div>

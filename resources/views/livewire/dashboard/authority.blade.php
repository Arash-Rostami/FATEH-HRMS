<div
        dir="rtl"
        x-data="{
    allOpen: false,
    fold: 'close',
    toggleAll(state) {
        this.allOpen = state;
        this.fold = state ? 'open' : 'close';
        this.$dispatch('authority-toggle-all', { open: state });
    },
    init() {
        this.$watch('fold', value => {
            const open = value === 'open';
            if (open === this.allOpen) return;
            this.toggleAll(open);
        });
    }
}"
        data-authority-page
        :data-authority-open="allOpen ? '1' : '0'"
        class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page"
       
>
    <div class="max-w-[88rem] mx-auto page-wrapper">

        <x-ui.title
                icon="verified_user"
                :title="$activeTab === 'employee' ? 'اختیارات سازمانی (نمای خلاصه)' : 'اختیارات سازمانی (نمای جزئیات)'" short="اختیارات"
                :count="$this->authorities->total()"
                countLabel="مورد"
        >
            <x-slot:actions>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.buttons.view-toggle
                            state="$wire.activeTab"
                            action="switchTab"
                            :modes="[
                                ['value' => 'employee', 'icon' => 'person', 'title' => 'نمای خلاصه'],
                                ['value' => 'manager', 'icon' => 'manage_accounts', 'title' => 'نمای جزئیات'],
                            ]"/>
                    <x-ui.buttons.view-toggle
                            state="fold"
                            action=""
                            :modes="[
                                ['value' => 'open', 'icon' => 'unfold_more', 'title' => 'باز کردن همه'],
                                ['value' => 'close', 'icon' => 'unfold_less', 'title' => 'بستن همه'],
                            ]"/>
                </div>
                <x-ui.buttons.title-more guide="authority">
                    <x-slot:actions>
                        <button
                                type="button"
                                @click="$dispatch('open-modal', { name: 'authority-legend' })"
                                title="راهنمای اختیارات سازمانی"
                                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div class="max-md:hidden">
                            <div x-on:click.stop>
                                <x-ui.modals.menu-row icon="person" label="نمای خلاصه" role="menuitemradio" checked="$wire.activeTab === 'employee'" click="if ($wire.activeTab !== 'employee') $wire.switchTab('employee')"/>
                                <x-ui.modals.menu-row icon="manage_accounts" label="نمای جزئیات" role="menuitemradio" checked="$wire.activeTab === 'manager'" click="if ($wire.activeTab !== 'manager') $wire.switchTab('manager')"/>
                                <x-ui.modals.menu-row icon="unfold_more" label-expr="fold === 'close' ? 'باز کردن همه' : 'بستن همه'" click="fold = fold === 'close' ? 'open' : 'close'"/>
                            </div>
                        </div>
                        <x-ui.modals.menu-row icon="help" label="راهنمای اختیارات سازمانی" click="open = false; $dispatch('open-modal', { name: 'authority-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-ui.modals.dialog name="authority-legend" title="راهنمای اختیارات سازمانی">
            @include('livewire.dashboard.authority.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        @include('livewire.dashboard.authority.filters')

        @island(name: 'authorities', always: true)
            <div class="relative">
                @include('livewire.dashboard.authority.list')
            </div>
        @endisland

    </div>
</div>

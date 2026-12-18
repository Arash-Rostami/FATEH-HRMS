@php( $isProfileTab = $activeTab !== 'onboarding')
<div
    class="relative w-full h-full p-4 md:p-8 overflow-y-auto scrollbar-hide animate-fade-page"
    x-data="settings()"
    @confirmation-confirmed.window="{{ confirmDialogListener(['confirmAction' => true]) }}"
    dir="rtl"
>
    <div class="max-w-[88rem] mx-auto">
        <x-ui.title
            :icon="$isProfileTab ? 'person' : 'apartment'"
            :title="$isProfileTab ? 'پروفایل کاربری' : 'آنبوردینگ'" :short="$isProfileTab ? 'پروفایل' : 'آنبوردینگ'"
        >
            <x-slot:actions>
                <x-ui.buttons.module-links :active="$isProfileTab ? 'profile' : 'onboarding'" :tabs="[
                    ['id' => 'profile', 'icon' => 'person', 'label' => 'پروفایل', 'click' => '$wire.setTab(\'info\')'],
                    ['id' => 'onboarding', 'icon' => 'apartment', 'label' => 'آنبوردینگ', 'condition' => !tenantOff('onboarding'), 'click' => '$wire.setTab(\'onboarding\')'],
                ]"/>
                <x-ui.buttons.title-more guide="profile">
                    <x-slot:actions>
                        @if($isProfileTab)
                            <button
                                type="button"
                                @click="$dispatch('open-modal', { name: 'profile-badge-legend' })"
                                wire:key="profile-actions-badges"
                                title="راهنمای نشانگر اعلان"
                                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                            >
                                <span class="material-symbols-rounded text-lg">notifications</span>
                            </button>
                            <button
                                type="button"
                                @click="$dispatch('open-modal', { name: 'profile-legend' })"
                                wire:key="profile-actions-legend"
                                title="راهنمای پروفایل"
                                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                            >
                                <span class="material-symbols-rounded text-lg">help</span>
                            </button>
                        @else
                            <button
                                type="button"
                                @click="$dispatch('open-modal', { name: 'onboarding-legend' })"
                                wire:key="profile-actions-onboarding"
                                title="راهنمای آنبوردینگ"
                                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                            >
                                <span class="material-symbols-rounded text-lg">help</span>
                            </button>
                        @endif
                    </x-slot:actions>
                    <x-slot:menu>
                        <div wire:key="profile-menu-links" class="hidden" data-declutter-menu-links>
                            @if($isProfileTab)
                                @unless(tenantOff('onboarding'))
                                    <x-ui.modals.menu-row icon="apartment" label="آنبوردینگ" click="open = false; $wire.setTab('onboarding')"/>
                                @endunless
                            @else
                                <x-ui.modals.menu-row icon="person" label="پروفایل" click="open = false; $wire.setTab('info')"/>
                            @endif
                        </div>
                        @if($isProfileTab)
                            <div wire:key="profile-menu-profile" class="contents">
                                <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'profile-badge-legend' })"/>
                                <x-ui.modals.menu-row icon="help" label="راهنمای پروفایل" click="open = false; $dispatch('open-modal', { name: 'profile-legend' })"/>
                            </div>
                        @else
                            <div wire:key="profile-menu-onboarding" class="contents">
                                <x-ui.modals.menu-row icon="help" label="راهنمای آنبوردینگ" click="open = false; $dispatch('open-modal', { name: 'onboarding-legend' })"/>
                            </div>
                        @endif
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        @if($isProfileTab)
            <div wire:key="profile-legend-dialogs" class="contents">
            <x-ui.modals.dialog name="profile-legend" title="راهنمای پروفایل">
                @include('livewire.dashboard.profile.legend')
            </x-ui.modals.dialog>

            <x-dashboard.modal.badge-legend
                name="profile-badge-legend"
                title="راهنمای نشانگر اعلان"
                :groups="$badgeLegendGroups"
            />
            </div>
        @endif

        <x-ui.modals.dialog name="onboarding-legend" title="راهنمای آنبوردینگ">
            @include('livewire.dashboard.profile.onboarding-legend')
        </x-ui.modals.dialog>

        <div class="w-full flex flex-col gap-5">
            @if($isProfileTab)
                <div wire:key="profile-header-branch" class="contents">
                    @include('livewire.dashboard.profile.header')
                </div>
            @endif

            <div class="flex flex-col lg:flex-row gap-6 items-start">
                @include('livewire.dashboard.profile.tabs')

                <div class="flex-1 w-full min-w-0 bg-[var(--md-sys-color-surface)] rounded-2xl p-1 shadow-sm min-h-[600px]">
                    <div class="border-b border-[var(--md-sys-color-outline-variant)]/40 px-4 py-3 flex items-center gap-2 mb-2">
                        <span class="material-symbols-rounded text-[var(--md-sys-color-primary)]">
                            {{ $tabs[$activeTab]['icon'] ?? 'person' }}
                        </span>
                        <h2 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">
                            {{ $tabs[$activeTab]['title'] ?? '' }}
                        </h2>
                    </div>

                    <div class="p-2 sm:p-4">
                        @if(isset($tabs[$activeTab]))
                            <div class="animate-fade-in">
                                <livewire:dynamic-component
                                    :component="$tabs[$activeTab]['component']"
                                    :wire:key="$tabs[$activeTab]['key']"
                                    :lazy="$tabs[$activeTab]['lazy']"
                                />
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

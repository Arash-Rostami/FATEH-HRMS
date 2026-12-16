@use('Morilog\Jalali\Jalalian')
<div
    dir="rtl"
    x-data="contact({ senderId: @js(auth()->id()), smsYear: @js(Jalalian::now()->getYear()) })"
    data-outgoing-sound="{{ asset('build/assets/audio/outgoing.mp3') }}"
    data-incoming-sound="{{ asset('build/assets/audio/incoming.mp3') }}"
    x-on:keydown.ctrl.k.window="focusSearch()"
    x-on:keydown.escape.window="onEscape($event)"
    x-on:smart-edit.window="enhanceFromMenu($event.detail.id, $event.detail.body)"
    x-on:message-forwarded="_syncSidebarAfterOwnAction($wire)"
    x-on:sms-sent.window="rememberSms($event.detail)"
    role="region"
    aria-label="پیام‌رسان"
    class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade"
   >

    <div class="max-w-[88rem] mx-auto page-wrapper h-full flex flex-col">

        <div class="contents" data-declutter-title>
        <x-ui.title
            icon="perm_contact_calendar"
            :count="$this->totalStaff"
            title="مخاطبین (پیام‌رسان)"
            countLabel="نفر">
            <x-slot:actions>
                <livewire:dashboard.messaging.switch-tabs active="contacts"/>
                <x-ui.buttons.title-more guide="contact">
                    <x-slot:actions>
                        <x-ui.buttons.chat-scale targets/>
                        @include('livewire.dashboard.messaging.font-picker')
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'messaging-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors">
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'messaging-feature-legend' })"
                            title="راهنمای پیام‌رسان و گروه"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors">
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div class="px-2 pt-1.5 pb-1" x-on:click.stop>
                            <p class="mb-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">اندازهٔ آیکون‌ها، دکمه‌ها یا متن پیام‌ها</p>
                            <x-ui.buttons.chat-scale spread targets/>
                        </div>
                        <x-ui.modals.menu-row icon="text_fields" label="فونت پیام‌ها" click="open = false; $dispatch('open-font', { bottom: $root.getBoundingClientRect().bottom, left: $root.getBoundingClientRect().left })"/>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'messaging-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای پیام‌رسان و گروه" click="open = false; $dispatch('open-modal', { name: 'messaging-feature-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>
        </div>

        @include('livewire.dashboard.messaging.legends')

        @include('components.dashboard.header.focus-chip')

        <x-ui.modals.max-backdrop/>
        <div class="chat-widget flex-1 min-h-0" :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">

            @island(name: 'sidebar')
                @include('livewire.dashboard.contact.sidebar')
            @endisland

            @island(name: 'messages')
                <main @class([
                            'hidden' => !$mobileShowChat,
                            'flex' => $mobileShowChat,
                            'flex-1 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)] relative bg-[var(--md-sys-color-background)] md:flex',
                        ]) x-bind:class="{ 'hidden': !$wire.mobileShowChat, 'flex': $wire.mobileShowChat }" x-layer.mobile="$wire.mobileShowChat" x-layer-close="backToList()">
                    @if($this->activeContact)
                        <div wire:key="pane-active" class="contents">
                            @include('livewire.dashboard.contact.header')
                            <button type="button" x-on:click="toggleHeaderDeclutter()" :aria-pressed="headerDeclutter"
                                    :aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی سربرگ'"
                                    :title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
                                    class="absolute top-4 end-5 z-30 h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                    :class="headerDeclutter ? 'flex' : 'hidden'">
                                <span class="material-symbols-rounded text-base rotate-90">unfold_more</span>
                            </button>
                            <button type="button" x-on:click="backToList()" aria-label="بازگشت به لیست گفتگوها" title="بازگشت به لیست گفتگوها"
                                    class="absolute top-4 start-5 z-30 h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                    :class="headerDeclutter ? 'flex' : 'hidden'">
                                <span class="material-symbols-rounded text-base">arrow_forward</span>
                            </button>

                            <x-ui.decor.chat-pattern x-show="backgroundPattern === 'on'"/>

                            @include('livewire.dashboard.contact.messages')

                            @include('livewire.dashboard.contact.composer')

                            @include('livewire.dashboard.contact.info')
                        </div>
                    @else
                        <div wire:key="pane-empty" class="contents">
                            <x-ui.modals.maximize-button class="absolute top-3 left-3 z-20"/>
                            @include('livewire.dashboard.contact.empty')
                        </div>
                    @endif
                </main>
            @endisland
        </div>

    </div>

    @include('livewire.dashboard.messaging.quote-chip')
    @include('livewire.dashboard.messaging.reaction-picker')
    @include('livewire.dashboard.messaging.forward')
    <x-ui.modals.sms scope="contact" :templates="$this->smsTemplates" />
</div>

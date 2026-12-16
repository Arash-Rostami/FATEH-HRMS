<div
    dir="rtl"
    x-data="channel()"
    data-outgoing-sound="{{ asset('build/assets/audio/outgoing.mp3') }}"
    data-incoming-sound="{{ asset('build/assets/audio/incoming.mp3') }}"
    x-on:keydown.escape.window="onEscape($event)"
    x-on:smart-edit.window="enhanceFromMenu($event.detail.id, $event.detail.body)"
    x-on:message-forwarded="_syncSidebarAfterOwnAction($wire)"
    x-on:confirmation-confirmed.window="if ($event.detail.method === 'leaveChannel') leaveChannel($event.detail.params); else if ($event.detail.method === 'deleteChannel') doDeleteChannel($event.detail.params); else if ($event.detail.method === 'changeChannelType') doChangeType(...$event.detail.params); else if ($event.detail.method === 'cancelInvite') doCancelInvite(...$event.detail.params)"
    role="region"
    aria-label="گروه‌ها"
    class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade"
    style="scrollbar-width: thin; scrollbar-color: color-mix(in srgb, var(--md-sys-color-primary) 30%, transparent) transparent;">

    <div class="max-w-[88rem] mx-auto page-wrapper h-full flex flex-col">

        <div class="contents" data-declutter-title>
        <x-ui.title icon="campaign" title="گروه‌ها">
            <x-slot:actions>
                <livewire:dashboard.messaging.switch-tabs active="channels"/>
                <x-ui.buttons.title-more guide="channel">
                    <x-slot:actions>
                        <x-ui.buttons.chat-scale targets/>
                        @include('livewire.dashboard.messaging.font-picker')
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'messaging-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'messaging-feature-legend' })"
                            title="راهنمای پیام‌رسان و گروه"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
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
                <span x-text="channelCount + ' ' + 'گروه'"
                      class="max-md:hidden text-[11px] font-bold px-2.5 py-1 rounded-lg group-has-[[data-unread]]/title:hidden bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]"></span>
            </x-slot:actions>
        </x-ui.title>
        </div>

        @include('livewire.dashboard.messaging.legends')

        @include('components.dashboard.header.focus-chip')

        <x-ui.modals.max-backdrop/>
        @include('livewire.dashboard.channel.manage-members')
        @include('livewire.dashboard.channel.manage-admins')

        <div class="chat-widget flex-1 min-h-0" :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">

            @island(name: 'sidebar')
                @include('livewire.dashboard.channel.sidebar')
            @endisland

            @island(name: 'messages')
                <main @class([
                    'hidden' => !$mobileShowChat,
                    'flex' => $mobileShowChat,
                    'flex-1 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)] relative bg-[var(--md-sys-color-background)] md:flex',
                ]) x-bind:class="{ 'hidden': !$wire.mobileShowChat, 'flex': $wire.mobileShowChat }" x-layer.mobile="$wire.mobileShowChat" x-layer-close="backToList()">
                    @if($createMode)
                        <div wire:key="pane-create" class="contents">
                            @include('livewire.dashboard.channel.create')
                        </div>
                    @elseif($browseMode)
                        <div wire:key="pane-browse" class="contents">
                            @include('livewire.dashboard.channel.browse')
                        </div>
                    @elseif($activeChannelId && $this->activeChannel)
                        <div wire:key="pane-active" class="contents">
                            @include('livewire.dashboard.channel.header')
                            <button type="button" x-on:click="toggleHeaderDeclutter()" :aria-pressed="headerDeclutter"
                                    :aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی سربرگ'"
                                    :title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
                                    class="absolute top-4 end-5 z-30 h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                    :class="headerDeclutter ? 'flex' : 'hidden'">
                                <span class="material-symbols-rounded text-base rotate-90">unfold_more</span>
                            </button>
                            <button type="button" x-on:click="backToList()" aria-label="بازگشت" title="بازگشت"
                                    class="absolute top-4 start-5 z-30 h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                    :class="headerDeclutter ? 'flex' : 'hidden'">
                                <span class="material-symbols-rounded text-base">arrow_forward</span>
                            </button>
                            <x-ui.decor.chat-pattern x-show="backgroundPattern === 'on'"/>
                            @include('livewire.dashboard.channel.messages')
                            @if($this->abilities['post'])
                                <div wire:key="channel-composer" class="contents">@include('livewire.dashboard.channel.composer')</div>
                            @else
                                <footer wire:key="channel-readonly" class="flex-shrink-0 flex items-center justify-center gap-2 px-4 py-4 border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)] bg-[var(--md-sys-color-surface-container-low)] text-xs text-[var(--md-sys-color-on-surface-variant)]">
                                    <span class="material-symbols-rounded text-[18px]">visibility</span>
                                    <span>خوشحالیم که در این گروه همراه ما هستید. در حال حاضر امکان مشاهده و جست‌وجوی پیام‌ها برای شما فراهم است</span>
                                </footer>
                            @endif
                            @include('livewire.dashboard.channel.info')
                        </div>
                    @else
                        <div wire:key="pane-empty" class="contents">
                            <x-ui.modals.maximize-button class="absolute top-3 left-3 z-20"/>
                            @include('livewire.dashboard.channel.empty')
                        </div>
                    @endif
                </main>
            @endisland
        </div>

    </div>

    @include('livewire.dashboard.messaging.quote-chip')
    @include('livewire.dashboard.messaging.forward')
    @include('livewire.dashboard.messaging.reaction-picker')

</div>

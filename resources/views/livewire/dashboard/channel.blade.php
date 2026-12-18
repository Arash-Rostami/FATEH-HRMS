<div
    dir="rtl"
    x-data="channel()"
    data-outgoing-sound="{{ asset('build/assets/audio/outgoing.mp3') }}"
    data-incoming-sound="{{ asset('build/assets/audio/incoming.mp3') }}"
    @if(chatSocketOn('channel')) data-signal="{{ json_encode(['key' => config('broadcasting.connections.reverb.key'), 'host' => config('chat.socket.host'), 'port' => config('chat.socket.port'), 'tls' => config('chat.socket.tls'), 'uid' => auth()->id()]) }}" @endif
    x-on:keydown.escape.window="onEscape($event)"
    x-on:smart-edit.window="enhanceFromMenu($event.detail.id, $event.detail.body)"
    x-on:message-forwarded="_syncSidebarAfterOwnAction($wire)"
    x-on:confirmation-confirmed.window="if ($event.detail.method === 'leaveChannel') leaveChannel($event.detail.params); else if ($event.detail.method === 'deleteChannel') doDeleteChannel($event.detail.params); else if ($event.detail.method === 'changeChannelType') doChangeType(...$event.detail.params); else if ($event.detail.method === 'cancelInvite') doCancelInvite(...$event.detail.params)"
    role="region"
    aria-label="گروه‌ها"
    class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade-page"
    style="scrollbar-width: thin; scrollbar-color: color-mix(in srgb, var(--md-sys-color-primary) 30%, transparent) transparent;">

    <div class="max-w-[88rem] shell-full mx-auto page-wrapper h-full flex flex-col">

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
                            <x-ui.buttons.form wire:key="channel-declutter-show" variant="tonal" size="sm-icon" icon="unfold_more" x-on:click="toggleHeaderDeclutter()" x-show="headerDeclutter" x-cloak x-bind:aria-pressed="headerDeclutter" aria-label="نمایش سربرگ" title="نمایش سربرگ" class="!absolute top-4 end-5 z-30 [&_span]:rotate-90"/>
                            <x-ui.buttons.form wire:key="channel-declutter-back" variant="tonal" size="sm-icon" icon="arrow_forward" x-on:click="backToList()" x-show="headerDeclutter" x-cloak aria-label="بازگشت" title="بازگشت" class="!absolute top-4 start-5 z-30"/>
                            <x-ui.decor.chat-pattern x-show="backgroundPattern === 'on'"/>
                            @include('livewire.dashboard.channel.messages')
                            @if($this->abilities['post'])
                                <div wire:key="channel-composer" class="contents">@include('livewire.dashboard.channel.composer')</div>
                            @else
                                <footer wire:key="channel-readonly" @if(chatPulseOn('channel')) data-pulse="1" @endif class="flex-shrink-0 flex items-center justify-center gap-2 px-4 py-4 shadow-[0_-1px_3px_rgb(0_0_0/0.08)] bg-[var(--md-sys-color-surface-container-low)] text-xs text-[var(--md-sys-color-on-surface-variant)]">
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
    @if(chatLiveOn('channel'))
        @include('livewire.dashboard.messaging.outbox')
    @endif

</div>

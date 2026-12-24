@php
    $p = $this->presenter;
    $channelList = $p->sidebar($this->channels, auth()->id());
    $totalUnread = $this->totalUnread;
    $hasMoreChannels = $this->hasMoreChannels;
@endphp
<aside @class([
    'chat-scale flex-shrink-0 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)]',
    'hidden' => $mobileShowChat,
    'flex' => !$mobileShowChat,
    'md:flex w-full md:w-[320px] lg:w-[360px]',
    'bg-[var(--md-sys-color-surface)] border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]'
]) x-bind:class="{ 'hidden': $wire.mobileShowChat, 'flex': !$wire.mobileShowChat, 'animate-slide-from-left': sbBack && !$wire.mobileShowChat && window.innerWidth < 768, 'sb-collapsed': sbCollapsed, 'animate-sidebar-slide': sbSlide }"
   aria-label="فهرست گروه‌ها" data-channel-count="{{ count($this->allChannelIds) }}" data-total-unread="{{ $totalUnread }}" data-newest-unread="{{ (int) $this->unreadMark->newest }}">

    <div class="flex-shrink-0 px-4 pt-4 pb-3">
        <div class="sb-head flex items-center justify-between mb-4">
            <div class="sb-fade flex items-center gap-2.5">
                <div @class(['w-8 h-8 rounded-lg flex items-center justify-center transition-colors', 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]' => $totalUnread, 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' => !$totalUnread])>
                    <span class="material-symbols-rounded text-[18px] font-fill">campaign</span>
                </div>
                <div>
                    <h1 class="text-sm font-semibold tracking-tight text-[var(--md-sys-color-on-surface)]">گروه‌ها</h1>
                    @php
                        $summary = $this->myChannelsSummary;
                        $listCount = $summary['total'];
                        $summaryParts = $listCount ? array_merge([convertToPersian((string) $listCount) . ' گروه'], array_filter([
                            $summary['open'] ? convertToPersian((string) $summary['open']) . ' عمومی' : '',
                            $summary['private'] ? convertToPersian((string) $summary['private']) . ' خصوصی' : '',
                        ])) : [];
                    @endphp
                    <p class="text-[10px] text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]" title="تفکیک گروه‌های شما بر اساس نوع">
                        {{ $listCount ? implode(' · ', $summaryParts) : 'گروه‌های موضوعی' }}
                    </p>
                </div>
            </div>
            <div class="sb-cluster ms-auto flex items-center gap-1.5">
                @if($totalUnread)
                    <span class="sb-fade min-w-[20px] h-5 px-1.5 rounded-md text-[10px] font-bold flex items-center justify-center
                                 bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]"
                          aria-label="{{ $totalUnread }} پیام خوانده‌نشده">
                        {{ $totalUnread > 99 ? '⁹⁹⁺' : $totalUnread }}
                    </span>
                @endif
                @include('livewire.dashboard.messaging.sidebar-toggle', ['margin' => 'ms-0'])
                <x-ui.modals.maximize-button size="rail" class="sb-fade md:hidden" x-cloak alpineClass="$store.focus.hideTools ? '!hidden' : ''"/>
                @if(count($channelList))
                    <button type="button"
                            x-show="!$store.focus.hideTools" x-cloak
                            x-on:click="$store.sound.toggleAll('channel')"
                            :aria-pressed="$store.sound.isAllMuted('channel')"
                            :aria-label="$store.sound.isAllMuted('channel') ? 'روشن کردن صدای همهٔ گروه‌ها' : 'بی‌صدا کردن همهٔ گروه‌ها'"
                            :title="$store.sound.isAllMuted('channel') ? 'روشن‌کردن صدای همهٔ گروه‌ها' : 'بی‌صدا کردن همهٔ گروه‌ها'"
                            class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                            :class="$store.sound.isAllMuted('channel') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                        <span class="material-symbols-rounded text-[14px]" x-text="$store.sound.isAllMuted('channel') ? 'volume_off' : 'volume_up'"></span>
                    </button>
                @endif
                <button type="button" x-show="$store.push.supported && !$store.focus.hideTools" x-cloak
                        x-on:click="$store.push.toggle('channel')"
                        :aria-pressed="$store.push.isEnabled('channel')"
                        :aria-label="$store.push.isEnabled('channel') ? 'غیرفعال کردن اعلان مرورگر' : 'فعال کردن اعلان مرورگر'"
                        :title="$store.push.isEnabled('channel') ? 'خاموش‌کردن اعلان مرورگر' : 'روشن‌کردن اعلان مرورگر'"
                        class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                        :class="$store.push.isEnabled('channel') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                    <span class="material-symbols-rounded text-[14px]" x-text="$store.push.isEnabled('channel') ? 'notifications_active' : 'notifications_off'"></span>
                </button>
            </div>
        </div>

        <div class="sb-fold">
            <x-ui.forms.search-field model="search" name="search" id="search"
                                     placeholder="جستجوی گروه..." aria-label="جستجوی گروه" overlay-title="جستجوی گروه"
                                     refresh-sidebar-on-close show-label />
        </div>
    </div>

    <div class="h-px mx-4 flex-shrink-0 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]"></div>

    <div class="sb-fold flex-shrink-0 px-4 pt-2.5 pb-2 flex items-center gap-1.5">
        <div role="tablist" aria-label="فیلتر گروه‌ها" class="flex items-center gap-1.5">
            @foreach([['all','همه'],['unread','خوانده‌نشده'],['readonly','کانال'],['archived','آرشیو']] as $f)
                <button wire:click="setFilter('{{ $f[0] }}')" wire:loading.attr="disabled" wire:target="selectChannel,setFilter" role="tab"
                        aria-selected="{{ $filter === $f[0] ? 'true' : 'false' }}"
                        aria-controls="channel-list"
                    @class([ 'px-2.5 py-1 rounded-lg text-[10px] font-bold transition-all duration-200',
                        'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $filter === $f[0],
                        'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' => $filter !== $f[0],
                    ])>{{ $f[1] }}</button>
            @endforeach
        </div>

        <button x-on:click="openCreate()" type="button" aria-label="ساخت گروه جدید" title="ساخت گروه جدید"
                class="ms-auto w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-200 active:scale-90
                       bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]
                       hover:!bg-[var(--md-sys-color-primary)] hover:!text-[var(--md-sys-color-on-primary)]">
            <span class="material-symbols-rounded text-[18px]">add_circle</span>
        </button>

        <button x-on:click="toggleBrowse()" type="button" aria-label="کاوش و پیوستن به گروه جدید"
                title="کاوش و پیوستن به گروه جدید"
                class="w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-200 active:scale-90
                       bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]"
                :class="$wire.browseMode
                    ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]'
                    : 'hover:!bg-[var(--md-sys-color-primary)] hover:!text-[var(--md-sys-color-on-primary)]'">
            <span class="material-symbols-rounded text-[18px]">explore</span>
        </button>
    </div>

    <div id="channel-list" class="flex flex-col overflow-y-auto py-1 contact-scrollbar" role="listbox">
        @forelse($channelList as $ch)
            <div wire:key="channel-{{ $ch['id'] }}" x-data="{ tagOpen: false }" x-on:click="selectChannel({{ $ch['id'] }})"
                    x-on:keydown.enter.prevent="selectChannel({{ $ch['id'] }})"
                    x-on:keydown.space.prevent="selectChannel({{ $ch['id'] }})"
                    data-rf="channel-{{ $ch['id'] }}" data-unread-id="{{ $ch['id'] }}" data-unread="{{ (int) $ch['unread'] }}"
                    data-notify-name="{{ $ch['name'] }}" data-notify-body="{{ $ch['last_message']['body'] ?? '' }}"
                    data-notify-sender="{{ $ch['last_message']['sender_name'] ?? '' }}" data-notify-mine="{{ !empty($ch['last_message']['is_mine']) ? '1' : '0' }}"
                    role="option"
                    tabindex="0"
                    aria-selected="{{ $activeChannelId === $ch['id'] ? 'true' : 'false' }}"
                    :style="{ order: $store.pinned.isPinned({{ $ch['id'] }}, 'channel') ? -1 : 0 }"
                    :title="sbCollapsed ? @js($ch['name']) : null"
                @class([
                    'sb-row group ripple-effect relative isolate w-full shrink-0 flex items-center gap-3 px-4 py-2.5 text-right transition-all duration-200 cursor-pointer rounded-md',
                    'bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_40%,transparent)] border-r-2 border-[var(--md-sys-color-primary)] rounded-r-none' => $activeChannelId === $ch['id'],
                    'hover:bg-[var(--md-sys-color-surface-variant)]' => $activeChannelId !== $ch['id'],
                ])>

                <x-ui.row-actions :id="$ch['id']" scope="channel" pin-noun="گروه" mute-noun="گروه"/>

                <div class="relative flex-shrink-0">
                    <div @class([
                        'w-10 h-10 rounded-xl flex items-center justify-center text-sm shadow-sm ring-1 select-none',
                        'ring-[var(--md-sys-color-tertiary)]' => $activeChannelId === $ch['id'],
                        'ring-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]' => $activeChannelId !== $ch['id'],
                        'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]' => $ch['kind'] === 'archived',
                        'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]' => $ch['kind'] === 'readonly',
                        'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' => !$ch['kind'] && $activeChannelId === $ch['id'],
                        'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => !$ch['kind'] && $activeChannelId !== $ch['id'],
                    ]) :title="sbCollapsed ? null : @js($ch['kind_label'])">
                        <span class="material-symbols-rounded text-[18px]">{{ $ch['icon'] }}</span>
                    </div>
                    @if($ch['unread'])
                        <span class="sb-rail-dot absolute -top-1 -end-1 min-w-[16px] h-4 px-1 rounded-md text-[9px] font-bold items-center justify-center ring-2 ring-[var(--md-sys-color-surface)] bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]">{{ $ch['unread'] > 99 ? '⁹⁹⁺' : $ch['unread'] }}</span>
                    @endif
                </div>

                <div class="sb-fade flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-1">
                        <p @class([
                            'text-[13px] truncate flex items-center gap-1.5',
                            'font-semibold text-[var(--md-sys-color-on-surface)]' => $ch['unread'],
                            'font-medium text-[var(--md-sys-color-on-surface-variant)]' => !$ch['unread'],
                        ]) title="{{ $ch['slug'] }}">
                            {{ $ch['name'] }}
                            @if(empty($ch['is_entered']))
                                <span class="w-2 h-2 rounded-full bg-[var(--md-sys-color-primary)] flex-shrink-0" title="جدید" aria-hidden="true"></span>
                            @endif
                        </p>
                        @if($ch['last_message'])
                            <time @class([
                                'text-[10px] flex-shrink-0',
                                'text-[var(--md-sys-color-primary)] font-medium' => $ch['unread'],
                                'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]' => !$ch['unread'],
                            ]) datetime="{{ $ch['last_message']['datetime'] }}">
                                {{ $ch['last_message']['time'] }}
                            </time>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-1 mt-px">
                        @if($ch['last_message'])
                            <p @class([
                                'text-[11px] truncate flex items-center gap-1',
                                'text-[var(--md-sys-color-on-surface)] font-medium' => $ch['unread'],
                                'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_70%,transparent)]' => !$ch['unread'],
                            ])>
                                @if($ch['last_message']['is_mine'])
                                    <span class="material-symbols-rounded text-[11px] flex-shrink-0 text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_50%,transparent)]">send</span>
                                @endif
                                <span dir="auto" class="min-w-0 truncate [unicode-bidi:plaintext]">{{ $ch['last_message']['body'] }}</span>
                            </p>
                        @else
                            <p class="text-[11px] truncate text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]">
                                {{ $ch['description'] ?: 'هنوز پیامی در این گروه نیست' }}
                            </p>
                        @endif

                        @if(!empty($ch['members_count']))
                            <span class="flex-shrink-0 inline-flex items-center gap-0.5 text-[10px] font-medium text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]" title="تعداد اعضا">
                                <span class="material-symbols-rounded text-[14px] scale-75" aria-hidden="true">group</span>{{ convertToPersian((string) $ch['members_count']) }}
                            </span>
                        @endif

                        @if($ch['unread'])
                            <span class="flex-shrink-0 min-w-[18px] h-[18px] px-1 rounded-md text-[10px] font-bold
                                         flex items-center justify-center
                                         bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]">
                                {{ $ch['unread'] > 99 ? '⁹⁹⁺' : $ch['unread'] }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div wire:key="channel-list-empty" class="contents">
                @php([$emptyIcon, $emptyTitle] = ['archived' => ['archive', 'گروهی در آرشیو نیست'], 'readonly' => ['podcasts', 'کانالی نیست']][$filter] ?? ['campaign', 'گروهی یافت نشد'])
                <x-ui.empty :icon="$emptyIcon" :title="$emptyTitle" variant="search" />
            </div>
        @endforelse

        @if($hasMoreChannels)
            <x-ui.buttons.load-more compact action="loadMoreChannels" island="sidebar" class="sb-fold"/>
        @endif
    </div>
</aside>

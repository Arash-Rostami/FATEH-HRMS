@php
    $p = $this->presenter;
    $contactList     = $p->sidebar($this->contacts, auth()->id());
    $totalUnread     = $this->totalUnread;
    $hasMoreContacts = $this->hasMoreContacts;
@endphp
<aside @class([
    'chat-scale flex-shrink-0 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)]',
    'hidden' => $mobileShowChat,
    'flex' => !$mobileShowChat,
    'md:flex w-full md:w-[320px] lg:w-[360px]',
    'bg-[var(--md-sys-color-surface)] border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]'
]) x-bind:class="{ 'hidden': $wire.mobileShowChat, 'flex': !$wire.mobileShowChat, 'animate-slide-from-left': sbBack && !$wire.mobileShowChat && window.innerWidth < 768, 'sb-collapsed': sbCollapsed, 'animate-sidebar-slide': sbSlide }"
   aria-label="فهرست گفت‌وگوها" data-total-unread="{{ $totalUnread }}" data-newest-unread="{{ (int) $this->unreadMark->newest }}">

    {{-- Header --}}
    <div class="flex-shrink-0 px-4 pt-4 pb-3">
        <div class="sb-head flex items-center justify-between mb-4">
            <div class="sb-fade flex items-center gap-2.5">
                <div
                    @class(['w-8 h-8 rounded-lg flex items-center justify-center transition-colors', 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]' => $totalUnread, 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' => !$totalUnread])>
                    <span class="material-symbols-rounded text-[18px] font-fill">forum</span>
                </div>
                <div>
                    <h1 class="text-sm font-semibold tracking-tight text-[var(--md-sys-color-on-surface)]">پیام‌رسان
                        داخلی</h1>
                    <p class="text-[10px] text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]">
                        اطلاعات مخاطبین</p>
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
                @if(count($contactList))
                    <button type="button"
                            x-show="!$store.focus.hideTools" x-cloak
                            x-on:click="$store.sound.toggleAll('contact')"
                            :aria-pressed="$store.sound.isAllMuted('contact')"
                            :aria-label="$store.sound.isAllMuted('contact') ? 'روشن کردن صدای همهٔ گفت‌وگوها' : 'بی‌صدا کردن همهٔ گفت‌وگوها'"
                            :title="$store.sound.isAllMuted('contact') ? 'روشن‌کردن صدای همهٔ گفت‌وگوها' : 'بی‌صدا کردن همهٔ گفت‌وگوها'"
                            class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                            :class="$store.sound.isAllMuted('contact') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                        <span class="material-symbols-rounded text-[14px]"
                              x-text="$store.sound.isAllMuted('contact') ? 'volume_off' : 'volume_up'"></span>
                    </button>
                @endif
                <button type="button" x-show="$store.push.supported && !$store.focus.hideTools" x-cloak
                        x-on:click="$store.push.toggle('contact')"
                        :aria-pressed="$store.push.isEnabled('contact')"
                        :aria-label="$store.push.isEnabled('contact') ? 'غیرفعال کردن اعلان مرورگر' : 'فعال کردن اعلان مرورگر'"
                        :title="$store.push.isEnabled('contact') ? 'خاموش‌کردن اعلان مرورگر' : 'روشن‌کردن اعلان مرورگر'"
                        class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                        :class="$store.push.isEnabled('contact') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                    <span class="material-symbols-rounded text-[14px]"
                          x-text="$store.push.isEnabled('contact') ? 'notifications_active' : 'notifications_off'"></span>
                </button>
            </div>
        </div>

        <div class="sb-fold">
            <x-ui.forms.search-field model="search" name="search" id="search"
                                     placeholder="جستجوی همکاران..." aria-label="جستجوی همکاران" overlay-title="جستجوی همکاران"
                                     refresh-sidebar-on-close show-label />
        </div>
    </div>

    <div
        class="h-px mx-4 flex-shrink-0 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]"></div>

    {{-- Filters --}}
    <div class="sb-fold flex-shrink-0 px-4 pt-2.5 pb-2 flex items-center gap-1.5" role="tablist" aria-label="فیلتر مخاطبین">
        @foreach([['all','همه'],['unread','خوانده‌نشده'],['online','آنلاین'],['archived','آرشیو']] as $f)
            <button wire:click="setFilter('{{ $f[0] }}')" wire:loading.attr="disabled" wire:target="selectContact,setFilter" role="tab"
                    aria-controls="contact-list"
                    aria-selected="{{ $filter === $f[0] ? 'true' : 'false' }}"
                @class([ 'px-2.5 py-1 rounded-lg text-[10px] font-bold transition-all duration-200',
                    'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $filter === $f[0],
                    'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' => $filter !== $f[0],
                ])>{{ $f[1] }}</button>
        @endforeach
    </div>

    {{-- Contact List --}}
    <div id="contact-list" class="flex flex-col overflow-y-auto py-1 contact-scrollbar" role="listbox">
        @forelse($contactList as $contact)
            <div wire:key="contact-{{ $contact['id'] }}" x-data="{ tagOpen: false }"
                 x-on:click="selectContact({{ $contact['id'] }})"
                 x-on:keydown.enter.prevent="selectContact({{ $contact['id'] }})"
                 x-on:keydown.space.prevent="selectContact({{ $contact['id'] }})"
                 data-rf="people-{{ $contact['id'] }}" data-unread-id="{{ $contact['id'] }}" data-unread="{{ (int) $contact['unread'] }}"
                 data-notify-name="{{ $contact['name'] }}" data-notify-body="{{ $contact['last_message']['body'] ?? '' }}"
                 data-notify-mine="{{ !empty($contact['last_message']['is_mine']) ? '1' : '0' }}" role="option" tabindex="0"
                 aria-selected="{{ $activeUserId === $contact['id'] ? 'true' : 'false' }}"
                 :style="{ order: $store.pinned.isPinned({{ $contact['id'] }}, 'contact') ? -2 : {{ $contact['occasion'] ? -1 : 0 }} }"
                 :title="sbCollapsed ? @js($contact['name']) : null"
                @class([
                    'sb-row group ripple-effect after:pointer-events-none relative isolate w-full shrink-0 flex items-center gap-3 px-4 py-2.5 text-right transition-all duration-200 cursor-pointer rounded-md',
                    'bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_40%,transparent)] border-r-2 border-[var(--md-sys-color-primary)] rounded-r-none' => $activeUserId === $contact['id'],
                    'hover:bg-[var(--md-sys-color-surface-variant)]' => $activeUserId !== $contact['id'],
                ])>

                <x-ui.row-actions :id="$contact['id']" scope="contact" pin-noun="گفتگو" mute-noun="مخاطب"/>

                <div class="relative flex-shrink-0">
                    <x-ui.avatar :image="null" :existingImage="$contact['avatar']" :alt="$contact['name']"
                                 :inactive="$contact['inactive']" size="md" icon-size="text-xl"
                                 :online="$contact['is_online']" :status="$contact['presence']" :focus="$contact['focus']" :uid="$contact['id']"/>
                    @if($contact['unread'])
                        <span class="sb-rail-dot absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-md text-[9px] font-bold items-center justify-center ring-2 ring-[var(--md-sys-color-surface)] bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]">{{ $contact['unread'] > 99 ? '⁹⁹⁺' : $contact['unread'] }}</span>
                    @endif
                </div>

                <div class="sb-fade flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span @class([
                                'truncate text-[13px] leading-tight',
                                'font-bold text-[var(--md-sys-color-on-surface)]' => $contact['unread'],
                                'font-medium text-[var(--md-sys-color-on-surface-variant)]' => !$contact['unread'],
                            ])>
                                {{ $contact['name'] }}
                            </span>
                            @if($contact['inactive'])
                                <x-ui.badge class="!px-1.5 !py-0.5 !text-[10px] shrink-0">غیرفعال</x-ui.badge>
                            @endif
                        </div>

                    </div>
                    <div class="flex items-center justify-between gap-1 mt-px">
                        @if($contact['last_message'])
                            <p @class([
                                'text-[11px] truncate flex items-center gap-1',
                                'text-[var(--md-sys-color-on-surface)] font-medium' => $contact['unread'],
                                'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_70%,transparent)]' => !$contact['unread'],
                            ])>
                                @if($contact['last_message']['is_mine'])
                                    <span @class([
                                        'material-symbols-rounded text-[11px] flex-shrink-0',
                                        'text-[var(--md-sys-color-primary)]' => $contact['last_message']['is_read'],
                                        'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_50%,transparent)]' => !$contact['last_message']['is_read'],
                                    ])>{{ $contact['last_message']['is_read'] ? 'done_all' : 'done' }}</span>
                                @endif
                                <span dir="auto" class="min-w-0 truncate [unicode-bidi:plaintext]">{{ $contact['last_message']['body'] }}</span>
                            </p>
                        @else
                            <p class="text-[11px] truncate text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]"
                               title="{{ $contact['org_title'] }}">
                                {{ $contact['position'] }}
                            </p>
                        @endif

                        <div class="flex items-center gap-1 shrink-0">
                            @if($contact['last_message'])
                                <time wire:key="contact-last-time" @class([
                                    'text-[10px] shrink-0 select-none tracking-tight leading-tight',
                                    'font-bold text-[var(--md-sys-color-primary)]' => $contact['unread'],
                                    'font-normal text-[var(--md-sys-color-on-surface-variant)] opacity-70' => !$contact['unread'],
                                ]) datetime="{{ $contact['last_message']['datetime'] }}">
                                    {{ $contact['last_message']['time'] }}
                                </time>
                            @endif
                            @if($contact['unread'])
                                <span class="flex-shrink-0 min-w-[18px] h-[18px] px-1 rounded-md text-[10px] font-bold
                                             flex items-center justify-center
                                             bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]">
                                    {{ $contact['unread'] > 99 ? '⁹⁹⁺' : $contact['unread'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                    @if($contact['occasion'])
                        <div wire:key="contact-occasion" class="flex justify-end mt-1" x-on:click.stop>
                            @if($contact['can_sms'])
                                <x-ui.buttons.form variant="none" wire:key="contact-occasion-sms" aria-label="ارسال پیامک تبریک"
                                    data-sms="{{ json_encode(['scope' => 'contact', 'id' => $contact['id'], 'name' => $contact['name'], 'type' => $contact['occasion'], 'key' => $contact['sms_key']]) }}"
                                    x-bind:disabled="smsAlreadySent(JSON.parse($el.dataset.sms).key)"
                                    x-bind:title="smsAlreadySent(JSON.parse($el.dataset.sms).key) ? 'پیامک تبریک ارسال شد' : 'ارسال پیامک تبریک'"
                                    x-on:click.stop="$dispatch('open-sms', JSON.parse($el.dataset.sms))"
                                    x-on:keydown.enter.stop x-on:keydown.space.stop
                                    class="!gap-0 rounded-md shrink-0 cursor-pointer transition-opacity hover:opacity-80 disabled:hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--md-sys-color-primary)]">
                                    <x-ui.badge variant="info" class="gap-1 !px-1.5 !py-0.5 !text-[10px]">
                                        <span>{{ $contact['occasion_tone']['label'] }}</span>
                                        <span class="material-symbols-rounded !text-[11px] shrink-0 !leading-none" aria-hidden="true"
                                              x-text="smsAlreadySent(JSON.parse($el.closest('button').dataset.sms).key) ? 'done_all' : 'sms'">sms</span>
                                    </x-ui.badge>
                                </x-ui.buttons.form>
                            @else
                                <x-ui.badge variant="info" wire:key="contact-occasion-chip"
                                    :title="$contact['has_cellphone'] ? 'ارسال پیامک تبریک ممکن نیست' : 'شمارهٔ همراه ثبت نشده'"
                                    class="gap-1 !px-1.5 !py-0.5 !text-[10px] shrink-0 select-none cursor-default">
                                    <span>{{ $contact['occasion_tone']['label'] }}</span>
                                    <span class="material-symbols-rounded !text-[11px] shrink-0 !leading-none" aria-hidden="true">{{ $contact['occasion_tone']['icon'] }}</span>
                                </x-ui.badge>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div wire:key="contact-sidebar-empty" class="contents">
                <x-ui.empty icon="person_search" title="کاربری یافت نشد" variant="search"/>
            </div>
        @endforelse

        @if($hasMoreContacts)
            <x-ui.buttons.load-more compact action="loadMoreContacts" island="sidebar" class="sb-fold"/>
        @endif
    </div>
</aside>

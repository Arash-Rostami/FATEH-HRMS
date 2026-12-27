@php
    $hasOlder = $this->hasOlder;
    $hasNewer = $this->hasNewer;
    $aiOn = channelAiOn();
@endphp

@php $chipNames = count($this->groupedMessages) > 0 ? array_keys($this->mentionMemberMap) : []; @endphp
@php $pin = $this->presenter->pinned($this->activeChannel, $this->readers); @endphp
@if($pin)
    @include('livewire.dashboard.messaging.pin-banner', ['canUnpin' => $this->abilities['post']])
@endif
<div class="relative z-10 h-0 shrink-0">
<div x-show="{{ count($chipNames) }} > 1 || typeFilterOpen || typeFilter || activeSender" x-cloak
     x-on:mouseenter="revealChips(); syncChipScroll()"
     x-on:mouseleave="scheduleChipsFade()"
     :class="[chipsVisible || typeFilterOpen || typeFilter || activeSender ? 'opacity-100 translate-y-0' : 'opacity-0 -translate-y-1 pointer-events-none', headerDeclutter ? 'h-0! py-0! opacity-0! overflow-hidden! border-b-0! pointer-events-none!' : '']"
     class="flex-shrink-0 absolute inset-x-0 top-0 z-10 px-3 md:px-6 py-1.5 md:py-2 bg-[var(--md-sys-color-surface)] border-b border-[var(--md-sys-color-outline-variant)]/20 transition-all duration-300">
    <div class="flex flex-row-reverse items-center gap-1.5 md:gap-2.5 min-w-0" :class="chipsVisible || typeFilterOpen || typeFilter || activeSender ? '' : 'pointer-events-none'">

        <div x-show="typeFilterOpen || typeFilter" x-cloak class="flex-shrink-0">
            @include('livewire.dashboard.messaging.type-filter')
        </div>

        <div x-show="{{ count($chipNames) }} > 1" class="flex-1 min-w-0 flex items-center gap-1 md:gap-1.5">
            <button type="button" x-show="chipScroll.prev" x-cloak x-on:click="pageChips(1)" aria-label="نام‌های قبلی"
                    class="flex-shrink-0 w-5 h-5 md:w-6 md:h-6 flex items-center justify-center rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-surface-container)] transition-all duration-150 active:scale-95 shadow-xs bg-[var(--md-sys-color-surface-container-highest)]">
                <span class="material-symbols-rounded text-[13px] md:text-[15px]">chevron_right</span>
            </button>

            <div id="sender-chip-track" x-init="syncChipScroll()" x-on:scroll.passive="syncChipScroll()"
                 class="flex-1 min-w-0 flex items-center gap-1 md:gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden scroll-smooth">
                @foreach($chipNames as $name)
                    <button type="button" wire:key="chip-{{ $name }}" x-on:click="filterSender(@js($name))"
                            :class="activeSender === @js($name)
                                ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-xs border-transparent font-semibold'
                                : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] border-[var(--md-sys-color-outline-variant)]/30 hover:bg-[var(--md-sys-color-surface-container-high)] hover:text-[var(--md-sys-color-on-surface)] hover:border-[var(--md-sys-color-outline-variant)]/60 font-medium'"
                            class="flex-shrink-0 inline-flex items-center justify-center h-6 md:h-7 px-2.5 md:px-3 rounded-lg text-[10px] md:text-[11px] leading-none tracking-tight whitespace-nowrap transition-all duration-150 select-none active:scale-95">
                        {{ $name }}
                    </button>
                @endforeach
            </div>

            <button type="button" x-show="chipScroll.next" x-cloak x-on:click="pageChips(-1)" aria-label="نام‌های بعدی"
                    class="flex-shrink-0 w-5 h-5 md:w-6 md:h-6 flex items-center justify-center rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-surface-container)] transition-all duration-150 active:scale-95 shadow-xs bg-[var(--md-sys-color-surface-container-highest)]">
                <span class="material-symbols-rounded text-[13px] md:text-[15px]">chevron_left</span>
            </button>
        </div>

        <button type="button" x-show="typeFilter || activeSender" x-cloak x-on:click="clearAllFilters()"
                class="flex-shrink-0 inline-flex items-center gap-1 h-6 md:h-7 px-2 md:px-2.5 rounded-lg text-[10px] md:text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)]/15 transition-all duration-150 active:scale-95 bg-[var(--md-sys-color-surface-container-highest)]">
            <span class="material-symbols-rounded text-[13px] md:text-[14px]">close</span>
            <span>همه</span>
        </button>
    </div>
</div>
</div>
<div id="msg-viewport"
     x-on:scroll.passive="$store.activityReactionPicker.close()"
     class="no-anchor flex flex-col flex-1 overflow-x-hidden overflow-y-auto px-4 md:px-8 border-none shadow-[inset_0_4px_20px_color-mix(in_srgb,var(--md-sys-color-shadow)_3%,transparent)] py-6 space-y-1 msg-scrollbar relative"
     x-bind:class="{
         'bg-[var(--md-sys-color-primary-container)]/20': isHighlighted,
         'bg-[var(--md-sys-color-surface)]': !isHighlighted
     }"
     role="log"
     aria-label="پیام‌های گروه"
     aria-live="polite"
     aria-relevant="additions">

    <div wire:key="load-older" class="flex justify-center py-2" x-show="$wire.hasOlder" x-transition style="{{ $hasOlder ? '' : 'display:none;' }}">
        <x-ui.buttons.load-more
            action="loadOlder"
            island="messages"
            :keep-place="true"
            text="پیام‌های قدیمی‌تر"
            loadingText="..."
            icon="expand_less"
            wire:loading.attr="disabled"
            wire:target="loadOlder"
            compact />
    </div>

    @php
        $readersMap = $this->readers;
    @endphp

    @forelse($this->groupedMessages as $date => $rawMessages)
        @php
            $p = $this->presenter;
            $group = $p->messageGroup($date, $rawMessages, auth()->id(), $this->editTimeLimit, $readersMap, $this->mentionMemberMap);
        @endphp

        <div wire:key="date-{{ $date }}" data-day="{{ $date }}" class="flex items-center gap-3 py-4" role="heading" aria-level="3" aria-label="{{ $group['label'] }}">
            <div class="flex-1 h-px bg-[linear-gradient(to_left,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent))]" aria-hidden="true"></div>
            <button type="button" x-on:click="toggleDays()" title="فهرست روزها" class="text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-lg shadow-sm cursor-pointer transition-colors bg-[color-mix(in_srgb,var(--md-sys-color-surface-variant)_85%,transparent)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)]">
                <span class="flex flex-col items-center gap-0.5 leading-tight">
                    <span>{{ $group['label'] }}</span>
                    <span class="text-[9px] font-normal opacity-70">({{ $group['relative'] }})</span>
                </span>
            </button>
            <div class="flex-1 h-px bg-[linear-gradient(to_right,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent))]" aria-hidden="true"></div>
        </div>

        @foreach($group['messages'] as $msg)
            @if($msg['id'] === $this->newMessagesAnchorId)
                <div wire:key="channel-new-messages" data-new-divider class="flex items-center gap-3 py-3" role="separator" aria-label="پیام‌های جدید">
                    <div class="flex-1 h-px bg-[linear-gradient(to_left,transparent,var(--md-sys-color-tertiary))]"></div>
                    <span class="text-[10px] font-bold tracking-widest px-2 py-0.5 rounded-lg flex items-center gap-1.5 bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]" title="نخستین پیام خوانده‌نشده">
                        <span class="material-symbols-rounded text-[12px]" aria-hidden="true">mark_chat_unread</span>پیام‌های جدید
                    </span>
                    <div class="flex-1 h-px bg-[linear-gradient(to_right,transparent,var(--md-sys-color-tertiary))]"></div>
                </div>
            @endif
            <div wire:key="cmsg-{{ $msg['id'] }}"
                 data-rf="channel-message-{{ $msg['id'] }}"
                 data-sender-name="{{ $msg['sender_name'] }}"
                 @if($msg['client_id'] && $msg['is_mine']) data-cid="{{ $msg['client_id'] }}" data-mine @endif
                 @if($loop->last && $loop->parent->last && $msg['is_mine']) data-tail="mine" @endif
                 data-types="{{ $msg['type_flags'] }}"
                 x-show="passesTypeFilter($el.dataset.types)"
                 x-on:click="if(window.getSelection().toString().trim()==='' && !$event.target.closest('a,button,[role=button],[contenteditable],input,textarea')) toggleActions({{ $msg['id'] }})"
                 :class="activeSender && $el.dataset.senderName !== activeSender ? 'opacity-40 grayscale transition-opacity' : ''"
                 @class([
                     'flex items-end gap-2 group bubble-enter',
                     'justify-start' => $msg['is_mine'],
                     'justify-end' => !$msg['is_mine'],
                     $msg['gap_class']
                 ]) style="animation-delay: {{ $msg['animation_delay'] }}s">

                @if($msg['is_last'])
                    <div wire:key="channel-msg-avatar" class="flex-shrink-0 self-end mb-0.5">
                        <x-ui.avatar :existingImage="$msg['sender_avatar']" :alt="$msg['sender_name']" :inactive="$msg['sender_inactive']"
                                     size="sm" icon="person" icon-size="text-base"
                                     :online="$msg['sender_online']" :status="$msg['sender_presence']" :focus="$msg['sender_focus']"/>
                    </div>
                @else
                    <div wire:key="channel-msg-spacer" class="flex-shrink-0 w-7" aria-hidden="true"></div>
                @endif

                <div class="max-w-[70%] md:max-w-[60%] lg:max-w-[55%] relative msg-bubble-cap"
                     :class="isEditing && editingMsgId === {{ $msg['id'] }} ? 'w-full !max-w-[80%] md:!max-w-[68%] lg:!max-w-[62%]' : ''">

                    @if($msg['is_mine'])
                    <div x-show="isEditing && editingMsgId === {{ $msg['id'] }}" style="display: none;"
                         data-edit-box="{{ $msg['id'] }}"
                         x-bind:class="aiEditBusy && aiEditId === {{ $msg['id'] }} ? 'ai-halo !ring-[color-mix(in_srgb,var(--ai-color)_25%,transparent)]' : ''"
                         class="relative scroll-my-6 rounded-xl overflow-hidden !bg-[var(--md-sys-color-surface)] ring-1 ring-[color-mix(in_srgb,var(--md-sys-color-primary)_45%,transparent)] ring-offset-0 shadow-[0_4px_24px_color-mix(in_srgb,var(--md-sys-color-primary)_18%,transparent)]">
                        <textarea dir="auto" wire:ignore.self x-model="editingBody"
                                  aria-label="ویرایش پیام"
                                  x-bind:disabled="aiEditBusy && aiEditId === {{ $msg['id'] }}"
                                  x-on:keydown.enter="if(!$event.shiftKey && !$event.isComposing){$event.preventDefault();saveEdit({{ $msg['id'] }})}"
                                  x-on:keydown.escape.stop="cancelEdit"
                                  x-effect="if (isEditing && editingMsgId === {{ $msg['id'] }}) openEdit($el)"
                                  x-on:input="fitEdit($el)"
                                  :style="{ fontFamily: fontFamilyValue() }"
                                  rows="1"
                                  class="w-full bg-transparent px-4 py-2.5 text-sm resize-none [unicode-bidi:plaintext] focus:outline-none leading-relaxed min-h-[40px] max-h-[320px] text-[var(--md-sys-color-on-surface)] placeholder:text-[var(--md-sys-color-on-surface-variant)]"></textarea>
                        @error('edit.editingBody')
                        <p wire:key="channel-edit-error" class="px-4 pb-1 text-[10px] text-[var(--md-sys-color-error)] flex items-center gap-1">
                            <span class="material-symbols-rounded text-[10px]">error</span>{{ $message }}
                        </p>
                        @enderror
                        @include('livewire.dashboard.messaging.ai-edit', ['msgId' => $msg['id'], 'scope' => 'channel', 'aiOn' => $aiOn, 'part' => 'status'])
                        <div class="flex items-center justify-between px-3 pb-2.5 pt-1.5 border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_20%,transparent)]">
                            <span class="hidden md:inline text-[9px] tracking-wide text-[var(--md-sys-color-on-surface-variant)] opacity-70">Enter ذخیره · Esc انصراف</span>
                            <div class="flex items-center gap-1.5 ms-auto">
                                <button x-on:click.prevent="cancelEdit"
                                        class="px-3.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-150 hover:brightness-90 active:scale-95 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_25%,transparent)] text-[var(--md-sys-color-on-surface-variant)]">
                                    انصراف
                                </button>
                                <button x-on:click.prevent="saveEdit({{ $msg['id'] }})"
                                        :disabled="(editingBody || '') === editingOriginal || (aiEditBusy && aiEditId === {{ $msg['id'] }})"
                                        data-loading:class="opacity-50"
                                        class="px-3.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-150 hover:shadow-[0_2px_8px_color-mix(in_srgb,var(--md-sys-color-primary)_35%,transparent)] hover:brightness-110 active:scale-95 disabled:opacity-40 bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]">
                                    ذخیره
                                </button>
                            </div>
                        </div>
                        @include('livewire.dashboard.messaging.ai-edit', ['msgId' => $msg['id'], 'scope' => 'channel', 'aiOn' => $aiOn, 'part' => 'meter'])
                    </div>
                    @endif

                    @include('livewire.dashboard.messaging.delete-confirm', ['msg' => $msg])

                    <div x-show="!(isEditing && editingMsgId === {{ $msg['id'] }}) && deletingId !== {{ $msg['id'] }}" class="relative">
                        <div @class([
                                  'relative msg-bubble touch-pan-y px-4 py-2.5 text-sm leading-relaxed break-words select-text cursor-default ' . $msg['bubble_radius'],
                                  'bubble-mine shadow-[0_3px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_28%,transparent),inset_0_1px_0_color-mix(in_srgb,white_12%,transparent)]' => $msg['is_mine'],
                                  'text-[var(--md-sys-color-on-surface)] shadow-[0_1px_6px_color-mix(in_srgb,var(--md-sys-color-shadow)_6%,transparent),inset_0_1px_0_color-mix(in_srgb,white_6%,transparent)] bg-[var(--md-sys-color-surface-container-highest)]' => !$msg['is_mine'],
                                  'ring-2 ring-[var(--md-sys-color-tertiary)]' => $msg['mentions_you']
                              ])
                             :style="isEmojiOnly(@js($msg['forwarded_html'] === null ? $msg['body_html'] : '')) && 'font-size:2rem;background:none;border:none;box-shadow:none;padding:0'"
                             :class="$store.pinned.isPinned(@js($msg['id']), @js('channel-message')) ? '!ring-2 !ring-[var(--md-sys-color-primary)]' : ''">

                            @if($msg['mentions_you'])
                                <span class="mention-you">
                                    <span class="material-symbols-rounded">alternate_email</span>
                                    اشاره به شما
                                </span>
                            @endif
                            @if(!$msg['is_mine'] && $msg['is_first'])
                                <p class="text-[10px] font-bold mb-1 text-[var(--md-sys-color-primary)] flex items-center gap-1">{{ $msg['sender_name'] }}@if($msg['sender_inactive'])<x-ui.badge class="!px-1.5 !py-0.5 !text-[10px]">غیرفعال</x-ui.badge>@endif</p>
                            @endif

                            @include('livewire.dashboard.messaging.reply-quote', ['msg' => $msg])
                            @include('livewire.dashboard.messaging.forward-quote', ['msg' => $msg])
                            @if($msg['body_html'] !== '')
                                <span dir="auto" class="block break-words [unicode-bidi:plaintext]" :style="isEmojiOnly(@js($msg['forwarded_html'] === null ? $msg['body_html'] : '')) ? fontFamilyStyle() : fontStyle({{ $msg['id'] }})">{!! $msg['body_html'] !!}</span>
                            @endif
                            @include('livewire.dashboard.messaging.message-attachments', ['msg' => $msg, 'listenable' => true])
                            @include('livewire.dashboard.messaging.message-actions', ['msg' => $msg, 'canReact' => $this->abilities['post'], 'canWrite' => $this->abilities['post'], 'pinnedId' => $pin['id'] ?? null, 'canEnhance' => $aiOn && $this->abilities['post'], 'pinScope' => 'channel-message'])
                        </div>

                        @include('livewire.dashboard.messaging.reactions', ['msg' => $msg, 'canReact' => $this->abilities['post']])

                        @if($msg['is_edited'] && !$msg['is_last'])
                            <div wire:key="channel-msg-edited" class="flex items-center gap-1.5 mt-1.5 {{ $msg['is_mine'] ? 'justify-start pl-1' : 'justify-end pr-1' }}">
                                <span class="text-[9px] tracking-wide font-medium italic text-[var(--md-sys-color-on-surface-variant)] opacity-45">ویرایش شده</span>
                            </div>
                        @endif
                        @php
                            $viewedAttachments = collect($msg['attachments'] ?? [])->filter(fn($a) => !empty($a['viewers']))->values();
                        @endphp
                        @if($msg['is_last'] || ($msg['is_mine'] && $viewedAttachments->isNotEmpty()))
                            <div wire:key="channel-msg-footer" class="flex items-center gap-1.5 mt-1.5 {{ $msg['is_mine'] ? 'justify-start pl-1' : 'justify-end pr-1' }}">
                                @if($msg['is_last'])
                                    @if($msg['is_edited'])
                                        <span class="text-[9px] tracking-wide font-medium italic text-[var(--md-sys-color-on-surface-variant)] opacity-45">ویرایش شده</span>
                                        <span class="w-[2px] h-[2px] rounded-full bg-[var(--md-sys-color-on-surface-variant)] opacity-30"></span>
                                    @endif
                                    <time class="text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] opacity-60" datetime="{{ $msg['datetime'] }}" dir="ltr">{{ $msg['time'] }}</time>
                                @endif
                                @if($msg['is_mine'])
                                    @php
                                        $rs = $this->presenter->readerSummary($msg);
                                        $hasReceipt = $msg['read_count'] > 0 || $viewedAttachments->isNotEmpty();
                                    @endphp
                                    @if(!$hasReceipt)
                                        <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">done</span>
                                    @else
                                    <x-ui.hover-popover wire:key="channel-receipt-{{ $msg['id'] }}" alignment="top-full left-0 mt-2 origin-top-left" width="w-64" surface="default">
                                        <x-slot:trigger>
                                            <span class="flex items-center gap-1">
                                                @if($msg['is_read_by_all'])
                                                    <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-primary)]">done_all</span>
                                                @elseif($msg['is_read'])
                                                    <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">done_all</span>
                                                @else
                                                    <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">done</span>
                                                @endif
                                                @if(!$msg['voice_only'] && count($rs['shown']) > 0)
                                                    <span class="flex -space-x-1">
                                                        @foreach($rs['shown'] as $r)
                                                            <span class="w-4 h-4 rounded-md overflow-hidden ring-2 ring-[var(--md-sys-color-surface)]">
                                                                <x-ui.avatar :existingImage="$r['avatar']" :alt="$r['name']" :inactive="$r['inactive']" icon="person" icon-size="text-[8px]" />
                                                            </span>
                                                        @endforeach
                                                    </span>
                                                    @if($rs['extra'] > 0)
                                                        <span class="w-4 h-4 rounded-md bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] text-[8px] font-bold flex items-center justify-center ring-2 ring-[var(--md-sys-color-surface)]" dir="ltr">+{{ convertToPersian($rs['extra']) }}</span>
                                                    @endif
                                                @endif
                                                @if($viewedAttachments->isNotEmpty())
                                                    <span class="w-4 h-4 rounded-md bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] text-[8px] font-bold flex items-center justify-center ring-2 ring-[var(--md-sys-color-surface)]" dir="ltr">{{ convertToPersian($viewedAttachments->sum('viewer_count')) }}</span>
                                                @endif
                                            </span>
                                        </x-slot:trigger>
                                        <x-slot:body>
                                            <div class="p-2.5 flex flex-col gap-2 max-h-[280px] overflow-y-auto">
                                                @if($msg['voice_only'] && $viewedAttachments->isEmpty())
                                                    <p wire:key="channel-not-heard" class="px-1 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)]">هنوز شنیده نشده</p>
                                                @endif
                                                @if(!$msg['voice_only'])
                                                <div wire:key="channel-read-by">
                                                    <p class="px-1 pb-1 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)]">
                                                        {{ $msg['read_count'] > 0 ? 'خوانده شده توسط' : 'ارسال شد' }}
                                                    </p>
                                                    @if($msg['read_count'] > 0)
                                                        <div class="flex flex-col gap-1.5">
                                                            @foreach($msg['readers'] as $r)
                                                                <div class="flex items-center gap-2">
                                                                    <span class="w-4 h-4 rounded-md overflow-hidden ring-2 ring-[var(--md-sys-color-surface)] flex-shrink-0">
                                                                        <x-ui.avatar :existingImage="$r['avatar']" :alt="$r['name']" :inactive="$r['inactive']" icon="person" icon-size="text-[8px]" />
                                                                    </span>
                                                                    <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface)] truncate flex-1 min-w-0">{{ $r['name'] }}</span>
                                                                    @if($r['read_at'])
                                                                        <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-60 flex-shrink-0" dir="ltr">{{ toJalali($r['read_at'], 'Y/m/d H:i') }}</span>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                @endif

                                                @if($viewedAttachments->isNotEmpty())
                                                    @if(!$msg['voice_only'])
                                                        <div wire:key="channel-files-divider" class="h-px bg-[var(--md-sys-color-outline-variant)]/40"></div>
                                                    @endif
                                                    @foreach($viewedAttachments as $att)
                                                        <div>
                                                            <p class="px-1 pb-1 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)]">
                                                                {{ isset($att['voice_label']) ? 'شنیده شده توسط' : 'دیده شده توسط' }}{{ count($msg['attachments'] ?? []) > 1 ? ' · ' . ($att['voice_label'] ?? $att['name']) : '' }}
                                                            </p>
                                                            <div class="flex flex-col gap-1.5">
                                                                @foreach($att['viewers'] as $viewer)
                                                                    <div class="flex items-center gap-2">
                                                                        <span class="w-4 h-4 rounded-md overflow-hidden ring-2 ring-[var(--md-sys-color-surface)] flex-shrink-0">
                                                                            <x-ui.avatar :existingImage="$viewer['avatar']" :alt="$viewer['name']" :inactive="$viewer['inactive']" icon="person" icon-size="text-[8px]" />
                                                                        </span>
                                                                        <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface)] truncate flex-1 min-w-0">{{ $viewer['name'] }}</span>
                                                                        <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-60 flex-shrink-0" dir="ltr">{{ toJalali($viewer['viewed_at'], 'Y/m/d H:i') }}</span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </x-slot:body>
                                    </x-ui.hover-popover>
                                    @endif
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

    @empty
        <div wire:key="empty-state" class="flex flex-col items-center justify-center flex-1 gap-5 text-center">
            <div class="w-20 h-20 rounded-3xl flex items-center justify-center shadow-lg bg-[linear-gradient(135deg,var(--md-sys-color-primary-container),var(--md-sys-color-secondary-container))] text-[var(--md-sys-color-on-primary-container)]" aria-hidden="true">
                <span class="material-symbols-rounded text-4xl">campaign</span>
            </div>
            <div>
                <p class="text-base font-bold text-[var(--md-sys-color-on-surface)]">شروع گفتگو در {{ $this->activeChannel->name }}</p>
                <p class="text-[11px] mt-2 leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">اولین پیام خود را در این گروه ارسال کنید</p>
            </div>
        </div>
    @endforelse

    <div id="msg-outbox" wire:ignore wire:key="msg-outbox-{{ $this->activeChannelId }}" class="contents"></div>

    <div wire:key="load-newer" class="flex justify-center py-2" x-show="$wire.hasNewer" x-transition style="{{ $hasNewer ? '' : 'display:none;' }}">
        <x-ui.buttons.load-more
            action="loadNewer"
            island="messages"
            wrap="loadNewer"
            text="پیام‌های جدیدتر"
            loadingText="..."
            icon="expand_more"
            wire:loading.attr="disabled"
            wire:target="loadNewer"
            compact />
    </div>

</div>

<div class="relative z-20 h-0 shrink-0">
@include('livewire.dashboard.messaging.latest-button', ['show' => 'showScrollFab || $wire.focusAnchorId != null', 'position' => 'absolute bottom-3 left-8 z-20'])

<div x-show="showUndo"
     x-transition:leave="transition ease-in duration-300"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-4"
     class="absolute bottom-3 left-1/2 -translate-x-1/2 z-50 flex items-center gap-4 px-5 py-3 rounded-lg shadow-2xl text-sm bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]">
    <button x-on:click="undoDelete()" class="font-bold transition-colors text-[var(--md-sys-color-on-primary)]">↻ بازگشت</button>
</div>
</div>

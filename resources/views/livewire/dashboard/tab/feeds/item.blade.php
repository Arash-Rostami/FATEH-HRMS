<div
    data-rf="feeds-{{ $feed->id }}"
    class="flex flex-col h-full max-md:h-auto bg-[var(--md-sys-color-surface)] rounded-2xl overflow-hidden shadow-sm relative group transition-all duration-300"
>
    <x-ui.card-bar active-expr="activeId == {{ $feed->id }}"/>

    @include('livewire.dashboard.tab.feeds.header', ['feed' => $feed])

    <div class="flex-1 overflow-y-auto max-md:overflow-y-visible scrollbar-hover-reveal p-5 md:p-6 space-y-5 pb-6">
        @if(!empty($feed?->media_paths))
            <div class="rounded-xl overflow-hidden bg-[var(--md-sys-color-surface-variant)] shadow-sm">
                @include('livewire.dashboard.tab.feeds.media', ['media' => $feed->media_urls])
            </div>
        @endif

        @if(!empty($feed?->content))
            @php $feedContent = $presenter->contentHtml($feed); @endphp
            <div x-data="{ expanded: false }" class="rich-colors text-sm leading-[2] text-[var(--md-sys-color-on-surface)] text-right text-justify" dir="rtl">
                <div class="relative overflow-hidden transition-[max-height] duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]"
                     :style="expanded ? ('max-height:' + $el.scrollHeight + 'px') : 'max-height: 12rem'">
                    {!! $feedContent !!}
                    @if(mb_strlen($feedContent) > 280)
                        <div x-show="!expanded" x-transition.opacity.duration.200ms class="absolute bottom-0 inset-x-0 h-8 pointer-events-none bg-gradient-to-t from-[var(--md-sys-color-surface)] to-transparent"></div>
                    @endif
                </div>
                @if(mb_strlen($feedContent) > 280)
                    <button type="button" @click="expanded = !expanded" class="text-[var(--md-sys-color-primary)] text-xs font-medium mt-2 inline-flex items-center gap-1 select-none rounded-xl px-2.5 py-1 -mx-2.5 transition-colors duration-200 hover:bg-[var(--md-sys-color-primary-container)]/50 hover:text-[var(--md-sys-color-on-primary-container)]">
                        <span class="material-symbols-rounded text-[14px] transition-transform duration-300" :class="expanded ? 'rotate-180' : ''">expand_more</span>
                        <span x-text="expanded ? 'بستن' : 'مشاهده بیشتر'"></span>
                    </button>
                @endif
            </div>
        @endif

        @php $flags = $presenter->feedFlags($feed); @endphp

        @if($flags['isPoll'] && !empty($feed?->poll_options))
            @php $poll = $presenter->pollData($feed); @endphp
            <div class="space-y-2 pt-1" dir="rtl">
                @foreach($poll['options'] as $index => $option)
                    @php $state = $presenter->optionState((int) $index, $poll); @endphp
                    <button
                        type="button"
                        @guest disabled @endguest
                        wire:click="vote({{ $feed->id }}, {{ $index }})"
                        wire:key="poll-opt-{{ $feed->id }}-{{ $index }}"
                        class="relative w-full overflow-hidden rounded-xl px-3 py-2.5 text-right transition-all duration-200 disabled:opacity-100 disabled:cursor-default {{ $state['isMine'] ? 'bg-[var(--md-sys-color-primary-container)]' : 'bg-[var(--md-sys-color-surface-container-highest)]' }} {{ auth()->check() ? 'cursor-pointer hover:brightness-95 active:scale-[0.99]' : '' }}"
                    >
                        @if($poll['showResults'])
                            <span wire:key="poll-bar-{{ $feed->id }}-{{ $index }}" class="absolute inset-y-0 right-0 bg-[var(--md-sys-color-primary)]/15 transition-all duration-500" style="width: {{ $state['pct'] }}%"></span>
                        @endif
                        <span class="relative flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-[13px] font-medium text-[var(--md-sys-color-on-surface)]">
                                @if($state['isMine'])
                                    <span class="material-symbols-rounded !text-[15px] text-[var(--md-sys-color-primary)]">check_circle</span>
                                @endif
                                {!! superClean($option) !!}
                            </span>
                            @if($poll['showResults'])
                                <span wire:key="poll-count-{{ $feed->id }}-{{ $index }}" class="flex shrink-0 items-center gap-2">
                                    <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ convertToPersian($state['count']) }}</span>
                                    @if($poll['total'] > 0)
                                        <span class="w-px h-3 bg-[var(--md-sys-color-outline-variant)]/50"></span>
                                        <span class="text-[13px] font-black text-[var(--md-sys-color-primary)]">%{{ convertToPersian($state['pct']) }}</span>
                                    @endif
                                </span>
                            @endif
                        </span>
                    </button>
                @endforeach

                <div class="flex items-center justify-between px-1 pt-0.5">
                    <span class="flex items-center gap-1.5">
                        @if($poll['showResults'])
                            <span wire:key="poll-total-{{ $feed->id }}" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ convertToPersian($poll['total']) }} رأی</span>
                        @else
                            <span wire:key="poll-hint-{{ $feed->id }}" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ $poll['secret'] ? ($poll['secretUntil'] ? 'نتایج پس از مهلت تعیین‌شده نمایش داده می‌شود' : 'نتایج این نظرسنجی پنهان است') : 'برای دیدن نتایج، رأی خود را ثبت کنید' }}</span>
                        @endif
                        @if($poll['isMultiple'])
                            <span class="text-[10px] font-medium rounded-lg px-2 py-0.5 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">چندانتخابی</span>
                        @endif
                    </span>
                    @auth
                        @if(!empty($poll['userVotes']))
                            <span class="flex items-center gap-1 text-[11px] font-medium text-[var(--md-sys-color-primary)] whitespace-nowrap">
                                <span class="material-symbols-rounded !text-[13px]">how_to_vote</span>
                                ثبت شد
                            </span>
                        @endif
                    @endauth
                </div>
            </div>
        @endif

        @if($lottery = $presenter->lotteryData($feed))
            @include('livewire.dashboard.tab.feeds.lottery', ['feed' => $feed, 'lottery' => $lottery])
        @endif

        @if($flags['showComments'])
        <div x-data="{ open: false, loaded: false }" class="mt-4">
            <button
                @click="open = !open; if (open) { revealComments($el, {{ $feed->id }}, loaded); if (!loaded) loaded = true; }"
                class="w-full flex items-center justify-between p-3 rounded-xl bg-[var(--md-sys-color-surface-variant)]/30 text-[var(--md-sys-color-primary)] text-sm font-bold transition-all hover:bg-[var(--md-sys-color-primary-container)]/30"
            >
                <div class="flex items-center gap-2">
                    <span class="material-symbols-rounded text-xl">forum</span>
                    <span>نظرات ({{ convertToPersian($feed->comments_count ?? 0) ?? '۰' }})</span>
                </div>
                <span
                    class="material-symbols-rounded transition-transform duration-200"
                    :class="open ? 'rotate-180' : ''"
                >expand_more</span>
            </button>

            <div x-show="open" x-collapse>
                @if($openedCommentFeeds[$feed->id] ?? false)
                    @include('livewire.dashboard.tab.feeds.comments', ['comments' => $feed?->comments, 'feed' => $feed])
                @endif
            </div>
        </div>
        @endif
    </div>

    @if($flags['showReactions'])
    <div class="px-3 md:px-4 py-2.5 border-t border-[var(--md-sys-color-outline-variant)]/20 bg-[color-mix(in_srgb,var(--md-sys-color-surface)_92%,transparent)] overflow-visible">
        @php($mineEmoji = $presenter->reactionState($feed)['selectedEmoji'])
        <div class="flex flex-wrap items-center gap-1">
            @foreach($feed->reactions->groupBy('emoji') as $emoji => $reactions)
                @php($names = $reactions->pluck('user.name')->filter()->implode('، '))
                <x-ui.hover-popover wire:key="feed-reaction-{{ $feed->id }}-{{ $emoji }}" width="w-64" surface="default">
                    <x-slot:trigger>
                        <button type="button"
                                wire:click="toggleReaction({{ $feed->id }}, '{{ $emoji }}')"
                                x-on:click.stop
                                aria-label="واکنش {{ $emoji }}: {{ $names }}"
                                x-bind:title="window.matchMedia('(hover: hover) and (pointer: fine)').matches ? null : @js($names)"
                                @class([
                                    'relative inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg text-[11px] font-bold transition-all active:scale-95',
                                    'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-110' => $emoji === $mineEmoji,
                                    'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60' => $emoji !== $mineEmoji,
                                ])>
                            <span class="text-[13px] leading-none">{!! superClean($emoji) !!}</span>
                            <span>{{ convertToPersian($reactions->count()) }}</span>
                        </button>
                    </x-slot:trigger>
                    <x-slot:body>
                        <div class="p-2.5 flex flex-col gap-1.5 max-h-[280px] overflow-y-auto">
                            <p class="px-1 pb-0.5 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)]">واکنش نشان داده شده توسط</p>
                            @foreach($reactions->pluck('user')->filter() as $u)
                                <div class="flex items-center gap-2">
                                    <span class="w-4 h-4 rounded-md overflow-hidden ring-2 ring-[var(--md-sys-color-surface)] flex-shrink-0">
                                        <x-ui.avatar :existingImage="$presenter->avatarUrl($u)" :alt="$u->name" icon="person" icon-size="text-[8px]" />
                                    </span>
                                    <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface)] truncate flex-1 min-w-0">{{ $u->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </x-slot:body>
                </x-ui.hover-popover>
            @endforeach

            @include('livewire.dashboard.tab.feeds.actions', ['feed' => $feed])
        </div>
    </div>
    @endif
</div>

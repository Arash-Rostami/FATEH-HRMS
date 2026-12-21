@use('Illuminate\Support\Js')

<div class="flex flex-col gap-4" wire:key="activity-{{ $activeProjectId }}" x-on:project-activity-refresh.window="$wire.refreshActivity()">
    @php($allEntryPairs = $presenter->activityPairs($this->activityFeed['rows']))

    @if($this->canPost || count($this->activityFeed['rows']))
    <x-ui.tools-panel wire:key="project-activity-tools" class="!overflow-visible [&>div:first-child]:inset-x-4" :hint="$this->canPost ? 'برای جست‌وجو، فیلتر و نظر جدید، باز کنید' : 'برای جست‌وجو و فیلتر، باز کنید'" x-init="toolsOpen = activitySearch !== '' || activityPinnedOnly || activityTypeFilter !== ''" x-on:attach-busy="toolsOpen = true" x-on:attach-dead="toolsOpen = true">
    @if(count($this->activityFeed['rows']))
        <div wire:key="project-activity-toolbar" class="flex flex-wrap items-center gap-2 max-md:justify-center">
            <div class="relative group flex-1 min-w-[200px] max-md:basis-full" x-data="{ fullscreen: false, get value() { return activitySearch }, set value(v) { activitySearch = v } }">
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[var(--md-sys-color-on-surface-variant)] group-focus-within:text-[var(--md-sys-color-primary)] transition-colors">
                    <span class="material-symbols-rounded text-[20px]">search</span>
                </div>

                <x-ui.forms.maximize-trigger class="inset-y-0 left-10"/>

                <input type="text" x-model="activitySearch" placeholder="جست‌وجو در فعالیت‌ها…" autocomplete="off" spellcheck="false"
                       class="md3-input md3-noring w-full pr-10 pl-20 h-10 leading-[40px] rounded-xl shadow-sm text-sm outline-none transition-all text-[var(--md-sys-color-on-surface)] border-0"/>

                <button type="button" title="حذف" x-show="activitySearch !== ''" x-cloak @click="activitySearch = ''"
                        class="absolute inset-y-0 left-0 pl-3 flex items-center text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-on-surface)] transition-colors">
                    <span class="material-symbols-rounded text-[18px]">close</span>
                </button>

                <x-ui.forms.maximize-overlay icon="search" title="جست‌وجو در فعالیت‌ها" single/>
            </div>
            <x-ui.buttons.form variant="tonal" size="icon" icon="bookmark" title="فقط نشان‌شده‌ها" aria-label="فقط نشان‌شده‌ها" @click="activityPinnedOnly = !activityPinnedOnly"
                    x-bind:class="activityPinnedOnly ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : ''"/>
            <div class="inline-flex items-center gap-1">
                @foreach([
                    'comment' => ['نظر', 'chat_bubble'],
                    'status_change' => ['تغییر وضعیت', 'sync_alt'],
                    'assignment' => ['ارجاع', 'person_add'],
                    'archive' => ['آرشیو', 'archive'],
                    'attachment' => ['پیوست', 'attach_file'],
                ] as $type => [$label, $icon])
                    <x-ui.buttons.form variant="tonal" size="icon" :icon="$icon" title="{{ $label }}" aria-label="{{ $label }}"
                            @click="activityTypeFilter = activityTypeFilter === '{{ $type }}' ? '' : '{{ $type }}'"
                            x-bind:class="activityTypeFilter === '{{ $type }}' ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : ''"/>
                @endforeach
            </div>
            <x-ui.buttons.form variant="tonal" size="icon" icon="download" title="خروجی متنی" aria-label="خروجی متنی" @click="exportActivity({{ Js::from($allEntryPairs) }})"/>
        </div>
    @endif
    @if($this->canPost)
    <form wire:key="project-activity-composer" wire:submit.prevent="postComment"
          class="flex flex-col gap-3"
          x-data="projectComposer(@entangle('activityComposer.body').live, @js($this->mentionCandidates->pluck('name')))"
          x-on:attach-busy="uploading = $event.detail.busy">
        <x-ui.forms.attach wire:model="activityComposer.files"
                           :accept="uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text')"
                           :max-kb="config('uploads.document')"
                           :max-files="config('uploads.max_files.reply')"
                           mimes="PDF، Word، Excel، تصویر و Markdown"
                           :files="$activityComposer->files"
                           :error="collect($errors->get('activityComposer.files*'))->flatten()->all()"
                           remove="removeActivityAttachment"
                           clear="$set('activityComposer.files', [])" />

        <div class="flex items-center gap-2.5">
            @auth
                <x-dashboard.user-avatar :user="auth()->user()" size="md" :badge="false"/>
            @endauth

            <div class="relative flex-1 min-w-0">
                <textarea x-ref="composer" rows="2" @input="onInput($event)" :value="value" @keydown.escape.window="open = false"
                          placeholder="تصمیم، تأیید یا دلیل تغییر را ثبت کنید… (@ برای اشاره)"
                          class="md3-fill w-full rounded-xl border-0 px-3 py-2 text-sm leading-6 text-[var(--md-sys-color-on-surface)] placeholder:text-[var(--md-sys-color-on-surface-variant)]/60 focus:outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)]/30 transition-colors"></textarea>

                <x-ui.forms.maximize-trigger class="top-2 left-2"/>
                <x-ui.forms.maximize-overlay icon="chat" title="نظر جدید"/>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.97]"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="absolute top-full mt-1.5 right-0 w-60 max-h-56 overflow-y-auto custom-scrollbar rounded-2xl bg-[var(--tool-amethyst-bg)] border border-[var(--tool-amethyst-color)]/30 shadow-[0_12px_32px_color-mix(in_srgb,var(--md-sys-color-scrim)_22%,transparent)] z-50">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-bold text-[var(--tool-amethyst-color)] border-b border-[var(--tool-amethyst-color)]/25">
                        <span class="material-symbols-rounded text-[15px] text-[var(--tool-amethyst-color)]">alternate_email</span>
                        ذکر نام
                    </div>
                    <template x-for="name in filtered" :key="name">
                        <button type="button" @click="pick(name)"
                                class="flex items-center gap-2 w-full text-right px-3 py-2 text-sm text-[var(--tool-amethyst-text)] hover:bg-[var(--tool-amethyst-color)]/15 transition-colors">
                            <span class="material-symbols-rounded text-[16px] text-[var(--tool-amethyst-color)]">person</span>
                            <span x-text="name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <x-ui.buttons.form type="submit" size="icon" icon="send" title="ارسال" aria-label="ارسال"
                    x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="postComment" class="shrink-0 [&_span]:rotate-180"/>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
            <div class="flex min-w-0 items-center gap-2">
                <p class="min-w-0 text-[11px] text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1" x-show="willNotify.length > 0" x-cloak>
                    <span class="material-symbols-rounded text-[13px] text-[var(--tool-amethyst-color)]">notifications</span>
                    <span class="truncate" x-text="willNotify.join('، ')"></span>
                </p>
                <span class="text-[11px]" :style="{ color: counterTone }"
                      x-text="(value || '').length + ' / ' + maxLength"></span>
            </div>
        </div>

        @error('activityComposer.body')  <p class="text-xs text-[var(--md-sys-color-error)] -mt-1">{{ $message }}</p> @enderror
    </form>
    @endif
    </x-ui.tools-panel>
    @endif
    @unless($this->canPost)
        <p wire:key="project-activity-composer-hint" class="flex items-center gap-1.5 px-1 text-xs text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[16px]">info</span>
            برای گفتگو از چت تیم و برای بحث دربارهٔ وظیفه از گفتگوی همان وظیفه استفاده کنید.
        </p>
    @endunless

    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden">
        <div id="activity-viewport" role="log" aria-live="polite" class="relative flex flex-col gap-4 p-4">
            @if(count($this->activityFeed['rows']))
                <div wire:key="project-activity-rail" class="absolute top-4 bottom-4 right-[13px] w-px bg-[var(--md-sys-color-outline-variant)] opacity-30"></div>
            @endif

            @forelse($this->groupedActivityFeed as $group)
                @php($groupPairs = $presenter->activityPairs($group['entries']))
                <div class="flex items-center gap-3 py-1.5" x-show="anyActivityVisible(@js($groupPairs))" wire:key="activity-date-{{ $group['date'] }}">
                    <div class="flex-1 h-px bg-[linear-gradient(to_left,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent))]"></div>
                    <x-ui.badge class="gap-1 !px-2 !py-0.5 !text-[10px] !font-bold tracking-wider">
                        {{ $group['label'] }}
                    </x-ui.badge>
                    <div class="flex-1 h-px bg-[linear-gradient(to_right,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent))]"></div>
                </div>

                @foreach($group['blocks'] as $block)
                @php($cluster = isset($block['count']))
                <div wire:key="activity-block-{{ $block['entries'][0]['id'] }}" class="contents" x-data="{ open: false }"
                     x-on:record-focus.window="if ($event.detail.type === 'activity' && $el.querySelector('[data-rf=activity-' + $event.detail.id + ']')) { open = true; $nextTick(() => $el.querySelector('[data-rf=activity-' + $event.detail.id + ']')?.scrollIntoView({ behavior: 'smooth', block: 'center' })) }">
                @if($cluster)
                    <div wire:key="activity-cluster-summary" class="relative animate-bubble-in"
                         x-show="activitySearch === '' && !activityPinnedOnly && activityTypeFilter === ''">
                        <span class="absolute top-3.5 right-[15px] w-[7px] h-[7px] rounded-full z-10 bg-[var(--md-sys-color-outline-variant)]"></span>
                        <div class="mr-7 flex flex-col items-center gap-1">
                            <div class="flex max-w-full items-center gap-1">
                                <button type="button" x-on:click="Livewire.dispatch('project-open-task', { taskId: {{ (int) $block['task_id'] }} })"
                                        class="inline-flex min-w-0 items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:brightness-110 transition">
                                    <span class="material-symbols-rounded text-[13px]">chat_bubble_outline</span>
                                    <span dir="auto" class="truncate">{{ convertToPersian($block['count']) }} پیام در وظیفه «{{ $block['task_title'] }}» · آخرین: {{ $block['latest_author'] }}: {{ $block['latest_snippet'] }}</span>
                                </button>
                                <button type="button" x-on:click="open = !open" :aria-expanded="open ? 'true' : 'false'" aria-label="نمایش پیام‌ها"
                                        class="shrink-0 flex items-center justify-center w-6 h-6 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60 transition">
                                    <span class="material-symbols-rounded text-[16px] transition-transform" :class="open ? 'rotate-180' : ''">expand_more</span>
                                </button>
                            </div>
                            <span class="block text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-60" title="{{ toJalali($block['latest_at']) }}">{{ toJalaliRelative($block['latest_at']) }}</span>
                        </div>
                    </div>
                @endif
                @foreach($block['entries'] as $entry)
                    <div class="relative animate-bubble-in" data-rf="activity-{{ $entry['id'] }}" wire:key="activity-entry-{{ $entry['id'] }}"
                         x-show="matchesActivityFilter(@js($entry['id']), @js(strip_tags($entry['body_html'] ?? $entry['body'] ?? '')), @js($entry['type'])){{ $cluster ? " && (open || activitySearch !== '' || activityPinnedOnly || activityTypeFilter !== '')" : '' }}">
                        <span @class([
                            'absolute top-3.5 right-[15px] w-[7px] h-[7px] rounded-full z-10',
                            'bg-[var(--md-sys-color-primary)]'                  => $entry['type'] === 'comment' && !($entry['mentions_you'] ?? false),
                            'bg-[var(--md-sys-color-error)] animate-pulse-ring'  => $entry['type'] === 'comment' &&  ($entry['mentions_you'] ?? false),
                            'bg-[var(--md-sys-color-outline-variant)]'          => $entry['type'] !== 'comment',
                        ])></span>

                        @if($entry['type'] === 'comment')
                            <div wire:key="project-activity-comment" @class([
                                'relative mr-7 px-3.5 py-3 rounded-2xl transition-colors group [&>div:first-child]:rounded-t-2xl',
                                'bg-[var(--md-sys-color-surface-container-highest)]' => !($entry['mentions_you'] ?? false),
                                'bg-[var(--md-sys-color-error-container)]/15' => $entry['mentions_you'] ?? false,
                            ])>
                                <x-ui.card-bar/>
                                <div class="flex items-start gap-3">
                                    <x-ui.avatar :existingImage="$entry['avatar_url'] ?? null" :alt="$entry['user_name'] ?? ''" size="md" :online="$entry['online'] ?? null" :uid="$entry['user_id'] ?: null"/>

                                    <div class="flex-1 min-w-0">
                                        <header class="flex items-center flex-wrap gap-x-2 gap-y-1 mb-1">
                                            <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)]" dir="auto">{{ $entry['user_name'] }}</span>
                                            <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">·</span>
                                            <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-70" title="{{ toJalali($entry['created_at']) }}">{{ toJalaliRelative($entry['created_at']) }}</span>

                                            @if($entry['mentions_you'] ?? false)
                                                <x-ui.badge variant="danger" class="gap-0.5 !px-2 !py-0.5 !text-[10px] !font-bold">
                                                    <span class="material-symbols-rounded text-[11px]">alternate_email</span>
                                                    شما را خطاب قرار داد
                                                </x-ui.badge>
                                            @endif

                                            @if($entry['is_edited'] ?? false)
                                                <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-50">(ویرایش‌شده)</span>
                                            @endif
                                        </header>

                                        @if($editingReplyId === $entry['id'])
                                            <div wire:key="activity-comment-edit" class="space-y-1.5 mt-1">
                                                <x-ui.forms.textarea label="ویرایش نظر" name="editingReplyBody" wire:model.defer="editingReplyBody" :rows="2"/>
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <x-ui.buttons.form variant="tonal" size="sm" wire:click="cancelEditComment">انصراف</x-ui.buttons.form>
                                                    <x-ui.buttons.form size="sm" wire:click="saveEditedComment" loading="saveEditedComment">ذخیره</x-ui.buttons.form>
                                                </div>
                                            </div>
                                        @else
                                        <div wire:key="activity-comment-view" class="contents">
                                            <p class="text-sm leading-6 break-words whitespace-pre-wrap text-[var(--md-sys-color-on-surface)]" dir="auto">{!! $entry['body_html'] !!}</p>

                                            @if(!empty($entry['files']))
                                                <div class="flex flex-wrap gap-1.5 mt-2">
                                                    @foreach($entry['files'] as $file)
                                                        @if($file['is_image'] ?? false)
                                                            <a href="{{ $file['url'] }}" data-fancybox="activity-{{ $entry['id'] }}" data-caption="{{ $file['name'] }}"
                                                               class="block w-24 h-24 rounded-lg overflow-hidden bg-[var(--md-sys-color-surface-container-highest)]">
                                                                <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy"
                                                                     class="w-full h-full object-cover">
                                                            </a>
                                                        @else
                                                            <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer"
                                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)] hover:brightness-110 active:scale-95 transition">
                                                                <span class="material-symbols-rounded text-[12px]">attach_file</span>
                                                                <span dir="auto">{{ $file['name'] ?? 'فایل' }}</span>
                                                                <span class="opacity-70">({{ $file['size_label'] }})</span>
                                                            </a>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif

                                            @php($grouped = $presenter->reactionGroups($entry['reactions'] ?? null))
                                            <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
                                                @foreach($grouped as $emoji => $reactors)
                                                    @php($mine = $reactors->contains(fn($r) => (int) $r['user_id'] === auth()->id()))
                                                    <button type="button" wire:click="toggleReaction({{ $entry['id'] }}, '{{ $emoji }}')"
                                                            title="{{ $reactors->pluck('user_name')->implode('، ') }}"
                                                            @class([
                                                                'inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold transition-all active:scale-95',
                                                                'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-110' => $mine,
                                                                'bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60' => !$mine,
                                                            ])>
                                                        <span class="text-[13px] leading-none">{{ $emoji }}</span>
                                                        <span>{{ convertToPersian($reactors->count()) }}</span>
                                                    </button>
                                                @endforeach

                                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="add_reaction" title="افزودن ریاکشن" aria-label="افزودن ریاکشن" @click="$store.activityReactionPicker.open({{ $entry['id'] }}, $event.currentTarget)"/>
                                            </div>

                                            <template x-teleport="body">
                                                <div x-show="$store.activityReactionPicker.is({{ $entry['id'] }})" x-cloak
                                                     x-transition:enter="transition ease-out duration-150"
                                                     x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.97]"
                                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                     x-transition:leave="transition ease-in duration-100"
                                                     x-transition:leave-start="opacity-100"
                                                     x-transition:leave-end="opacity-0"
                                                     @click.outside="$store.activityReactionPicker.close()"
                                                     :style="{ top: $store.activityReactionPicker.top + 'px', right: $store.activityReactionPicker.right + 'px' }"
                                                     class="reaction-picker fixed z-30 p-2 rounded-2xl bg-[var(--md-sys-color-surface-container-high)] border border-[var(--md-sys-color-outline-variant)]/50 shadow-[0_12px_32px_color-mix(in_srgb,var(--md-sys-color-scrim)_22%,transparent)]">
                                                    <div class="grid grid-cols-7 gap-0.5 max-w-[260px]">
                                                        <template x-for="emoji in $store.activityReactionPicker.reactions" :key="emoji">
                                                            <button type="button"
                                                                    @click="$store.activityReactionPicker.close(); $wire.toggleReaction({{ $entry['id'] }}, emoji).catch(() => {})"
                                                                    class="flex items-center justify-center w-8 h-8 rounded-lg hover:bg-[var(--md-sys-color-primary-container)]/40 hover:scale-110 active:scale-90 transition text-base">
                                                                <span x-text="emoji"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>

                                            <div class="flex items-center gap-0.5 mt-1.5 -mb-1 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity duration-150">
                                                @php($pinned = '$store.pinned.isPinned(' . (int) $entry['id'] . ", 'activity')")
                                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="bookmark"
                                                        x-show="!$store.focus.hideTools"
                                                        x-cloak
                                                        @click="$store.pinned.togglePin({{ (int) $entry['id'] }}, 'activity')"
                                                        x-bind:class="{{ $pinned }} ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : ''"
                                                        x-bind:aria-pressed="{{ $pinned }} ? 'true' : 'false'"
                                                        x-bind:aria-label="{{ $pinned }} ? 'برداشتن نشان' : 'نشان کردن'"
                                                        x-bind:title="{{ $pinned }} ? 'برداشتن نشان' : 'نشان کردن'"/>

                                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="content_copy" title="کپی متن" aria-label="کپی متن"
                                                        x-show="!$store.focus.hideTools"
                                                        x-cloak
                                                        @click="copyText({{ Js::from(strip_tags($entry['body_html'] ?? '')) }}, 'متن نظر کپی شد')"/>

                                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="link" title="کپی لینک" aria-label="کپی لینک"
                                                        x-show="!$store.focus.hideTools"
                                                        x-cloak
                                                        @click="copyText({{ Js::from(route('projects', ['open' => $activeProjectId, 'tab' => 'activity', 'focus_entry' => $entry['id']])) }}, 'لینک نظر کپی شد')"/>

                                                @if($entry['can_modify'])
                                                    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="edit" title="ویرایش" aria-label="ویرایش"
                                                            wire:click="startEditComment({{ $entry['id'] }}, {{ Js::from($entry['body']) }})"/>
                                                    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="delete" title="حذف" aria-label="حذف"
                                                            @click="confirmDeleteComment({{ $entry['id'] }})"/>
                                                @endif
                                            </div>

                                            @if($entry['can_modify'])
                                                <div x-show="activityDeletingId === {{ $entry['id'] }}" x-cloak
                                                     class="flex items-center gap-2 mt-2 px-3.5 py-2.5 rounded-lg bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]">
                                                    <span class="material-symbols-rounded text-[15px] opacity-80">delete_forever</span>
                                                    <span class="text-xs font-semibold flex-1">حذف این نظر؟</span>
                                                    <x-ui.buttons.form variant="tonal" size="sm" @click="cancelDeleteComment()">انصراف</x-ui.buttons.form>
                                                    <x-ui.buttons.form variant="danger" size="sm" wire:click="deleteComment({{ $entry['id'] }})" loading="deleteComment">حذف</x-ui.buttons.form>
                                                </div>
                                            @endif
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <div wire:key="project-activity-event" class="flex flex-col items-center gap-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:brightness-110 transition">
                                    <span class="material-symbols-rounded text-[13px]">{{ $entry['icon'] }}</span>
                                    <span dir="auto">{{ $entry['body'] }}</span>
                                    @if($entry['task_progress'] !== null)
                                        <span class="mr-1 pr-1.5 border-r border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent)]" title="پیشرفت چک‌لیست وظیفه">{{ convertToPersian($entry['task_progress']) }}٪</span>
                                    @endif
                                </span>
                                <span class="block text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-60" title="{{ toJalali($entry['created_at']) }}"><span dir="auto">{{ $entry['user_name'] }}</span> · {{ toJalaliRelative($entry['created_at']) }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
                </div>
                @endforeach
            @empty
                <div wire:key="project-activity-empty" class="contents">
                    <x-ui.empty icon="timeline" title="هنوز فعالیتی ثبت نشده" variant="list"/>
                </div>
            @endforelse

            @if(count($this->activityFeed['rows']))
                <div wire:key="project-activity-no-visible-results" x-show="!anyActivityVisible(@js($allEntryPairs))" x-cloak>
                    <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" variant="list"/>
                </div>
            @endif
        </div>
    </div>

    @if($this->activityFeed['hasMore'])
        <div wire:key="project-activity-load-older" class="flex justify-center pb-2 w-full">
            <x-ui.buttons.form variant="tonal" x-on:click="loadOlderActivity()" x-bind:disabled="_loadingOlderActivity">
                <span x-show="!_loadingOlderActivity">نمایش فعالیت‌های قدیمی‌تر</span>
                <span x-show="_loadingOlderActivity" x-cloak>در حال بارگذاری...</span>
            </x-ui.buttons.form>
        </div>
    @endif
</div>

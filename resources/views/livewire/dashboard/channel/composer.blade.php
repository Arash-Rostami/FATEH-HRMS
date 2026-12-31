@use('App\Services\Messaging\AttachmentScreening')
@php($draftAi = channelAiOn())
<footer data-room="{{ $this->activeChannelId }}" @if(chatLiveOn('channel')) data-live="1" @endif @if(chatPulseOn('channel')) data-pulse="1" @endif data-no-keep class="relative has-[.z-40:not([style*=none])]:z-30 flex-shrink-0 shadow-[0_-1px_3px_rgb(0_0_0/0.08)] backdrop-blur-sm bg-[color-mix(in_srgb,var(--md-sys-color-surface)_90%,transparent)]">
    @include('livewire.dashboard.messaging.connection-badge')
    @error('composer.body')
    <div class="flex items-center gap-1.5 px-4 pt-2.5 text-[11px] text-[var(--md-sys-color-error)]" role="alert">
        <span class="material-symbols-rounded text-[13px]">error_outline</span>
        <span>{{ $message }}</span>
    </div>
    @enderror

    <div class="relative">
        @include('livewire.dashboard.messaging.emoji-picker')

        <div x-show="mentionOpen" x-on:click.outside="mentionOpen = false" x-cloak x-transition
             class="absolute bottom-full end-4 mb-2 p-1.5 rounded-xl z-40 min-w-[220px] max-h-[240px] overflow-y-auto bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]"
             role="listbox" aria-label="اشاره به کاربر">
            <template x-for="(name, i) in mentionMatches" :key="i">
                <button type="button" x-on:click.prevent="pickMention(i)"
                        x-on:mouseenter="mentionActiveIndex = i"
                        :class="mentionActiveIndex === i ? 'bg-[var(--md-sys-color-primary-container)]' : 'hover:bg-[var(--md-sys-color-surface-variant)]'"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[12.5px] font-medium text-[var(--md-sys-color-on-surface)] transition-colors text-start">
                    <span class="material-symbols-rounded text-[15px] flex-shrink-0 text-[var(--md-sys-color-primary)]">alternate_email</span>
                    <span class="truncate" x-text="name"></span>
                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" :class="$wire.mentionMemberPresence[name]?.presence_class" :title="$wire.mentionMemberPresence[name]?.presence_label"></span>
                    <span x-show="$wire.mentionMemberPresence[name]?.reachable === false" x-cloak class="ms-auto shrink-0 px-1.5 py-0.5 rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold leading-none">پاسخ‌گو نیست</span>
                </button>
            </template>
            <p x-show="mentionOpen && mentionMatches.length === 0" class="px-2.5 py-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)] opacity-60">کاربری یافت نشد</p>
        </div>

        @include('livewire.dashboard.messaging.reply-bar')

        @include('livewire.dashboard.messaging.upload-progress')

        @include('livewire.dashboard.messaging.staged-attachments', ['room' => 'channel'])

        @error('composer.attachments')<p class="text-[10px] text-[var(--md-sys-color-error)] mx-4 mt-1.5">{{ $message }}</p> @enderror
        @error('composer.attachments.*') <p class="text-[10px] text-[var(--md-sys-color-error)] mx-4 mt-1.5">{{ $message }}</p> @enderror

        <div class="flex flex-wrap items-center gap-1.5 px-4 py-2.5">
            <div x-data="{ len: 0 }"
                 x-effect="len = chars($wire.composer.body)"
                 class="flex-1 min-w-0 order-1 relative rounded-xl transition-all duration-200 bg-[var(--md-sys-color-surface-variant)] border"
                 :class="[
                     replyingTo ? 'rounded-t-none' : '',
                     (($wire.composer.body && $wire.composer.body.length > 0) || $wire.composer.attachments.length > 0)
                         ? 'border-[var(--md-sys-color-primary)]'
                         : 'border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)]'
                 ]">
                <div class="relative">
                <textarea id="msg-ta" dir="rtl" wire:ignore.self
                          wire:model.defer="composer.body"
                          wire:loading.attr="disabled" wire:target="send"
                          x-on:keydown="onComposerKeydown($event)"
                          x-init="initAutoResize($el)"
                          x-on:input="len = chars($el.value); autoGrow($el, 160); autoDirection($el); detectMention($event)"
                          x-on:paste="pasteImage($event, 'composer-cattachments')"
                          rows="1" placeholder="پیام خود را بنویسید..." aria-label="متن پیام"
                          class="w-full bg-transparent px-3 {{ $draftAi ? '!pe-8' : '' }} py-2.5 text-sm resize-y focus:outline-none leading-relaxed min-h-[40px] max-h-[280px] field-sizing-content text-[var(--md-sys-color-on-surface)] disabled:opacity-60 placeholder:text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_50%,transparent)]"></textarea>
                @if($draftAi)
                    <x-ui.buttons.ai-corner wire:key="channel-draft-ai" show="len > 0 && !aiOut" x-init="loadAiQuota()" click="enhanceDraft()" title="بازنویسی پیام؛ متن محرمانه وارد نکنید" label="بازنویسی هوشمند پیام"/>
                @endif
                </div>
                @include('livewire.dashboard.messaging.ai-edit', ['msgId' => "'draft'", 'scope' => 'channel-draft', 'aiOn' => $draftAi, 'part' => 'inline'])
                
                <span x-show="len === 0" dir="rtl"
                      class="hidden lg:flex absolute inset-0 items-center justify-center gap-1.5 text-[10px] pointer-events-none text-[var(--md-sys-color-on-surface-variant)] opacity-50"
                      aria-hidden="true">
                    <span class="inline-flex items-center gap-1"><kbd class="px-1 py-px rounded bg-[var(--md-sys-color-surface)] font-sans text-[9px] font-bold">Enter</kbd>ارسال</span>
                    <span class="opacity-50">·</span>
                    <span class="inline-flex items-center gap-1"><kbd class="px-1 py-px rounded bg-[var(--md-sys-color-surface)] font-sans text-[9px] font-bold">Shift+Enter</kbd>خط جدید</span>
                </span>
                <span x-show="len > 3600"
                      x-text="len + ' / 4000'"
                      class="md:hidden absolute bottom-1.5 {{ $draftAi ? 'end-10' : 'end-3' }} text-[10px] font-medium pointer-events-none"
                      :class="len > 3900 ? 'text-[var(--md-sys-color-error)]' : 'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]'"
                      aria-live="polite"></span>
            </div>

            <div class="contents md:flex md:flex-col md:justify-between md:items-center md:h-[42px] md:order-2 md:flex-shrink-0">
            <div class="contents md:flex md:items-center md:gap-1.5">
            <x-ui.buttons.form size="sm-icon" x-on:click.prevent="sendMessage" x-show="!$data.recording"
                    wire:loading.attr="disabled" wire:target="send"
                    loading="send"
                    class="flex-shrink-0 order-3 md:order-4 shadow-none hover:brightness-110 hover:-translate-y-0.5 disabled:hover:translate-y-0"
                    x-bind:class="{
                        'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]': $wire.composer.body || $wire.composer.attachments.length > 0,
                        'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] md:bg-transparent{{ tenantOff('channel:voice') ? '' : ' !hidden' }}': !$wire.composer.body && !$wire.composer.attachments.length,
                    }"
                    aria-label="ارسال پیام">
                <span wire:loading.remove wire:target="send" class="material-symbols-rounded text-[18px] md:text-[14px] font-fill rotate-180">send</span>
            </x-ui.buttons.form>

            <button x-on:click.prevent="openMentionPicker()" type="button" aria-label="اشاره به کاربر"
                    class="flex-shrink-0 w-8 h-8 md:w-8 md:h-7 order-4 md:order-2 rounded-lg hidden md:flex items-center justify-center transition-all hover:brightness-95 active:scale-90 bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] md:bg-transparent md:hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] md:hover:text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[18px] md:text-[14px]" :class="mentionOpen ? 'text-[var(--md-sys-color-primary)]' : ''">alternate_email</span>
            </button>

            <button x-on:click="emojiOpen=!emojiOpen" type="button" aria-label="ایموجی"
                    class="flex-shrink-0 w-8 h-8 md:w-8 md:h-7 order-4 md:order-2 ms-auto md:ms-0 rounded-lg hidden md:flex items-center justify-center transition-all hover:brightness-95 active:scale-90 bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] md:bg-transparent md:hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] md:hover:text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[18px] md:text-[14px]"
                      :class="emojiOpen ? 'text-[var(--md-sys-color-primary)]' : ''"
                      x-text="emojiOpen ? 'sentiment_satisfied_alt' : 'sentiment_satisfied'"></span>
            </button>

            <label for="composer-cattachments" aria-label="افزودن فایل ضمیمه" class="flex-shrink-0 w-8 h-8 md:w-8 md:h-7 order-5 md:order-3 rounded-lg hidden md:flex items-center justify-center transition-all hover:brightness-95 active:scale-90 cursor-pointer bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] md:bg-transparent md:hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] md:hover:text-[var(--md-sys-color-primary)]">
                <span class="material-symbols-rounded text-[18px] md:text-[14px]">attach_file</span>
            </label>
            @unless(tenantOff('channel:voice'))
                @include('livewire.dashboard.messaging.voice', ['inputId' => 'composer-cattachments', 'pilot' => 'channel:voice'])
            @endunless
            </div>
            <div class="hidden md:flex items-center justify-center w-full h-[14px]" aria-hidden="true">
                <span class="text-[10px] leading-[11px] font-medium tabular-nums whitespace-nowrap"
                      :class="(4000 - chars($wire.composer.body)) < 100 ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface-variant)] opacity-60'"
                      x-text="{{ tenantOff('channel:voice') ? '' : "\$data.recording || (!\$wire.composer.body && !\$wire.composer.attachments.length) ? 'صدا تا ۵ دقیقه' : " }}(4000 - chars($wire.composer.body)).toLocaleString('fa-IR') + ' باقی‌مانده'"></span>
            </div>
            <span class="sr-only" aria-live="polite"
                  x-text="(4000 - chars($wire.composer.body)) < 100 ? (4000 - chars($wire.composer.body)) + ' کاراکتر باقی‌مانده' : ''"></span>
            </div>
            <input id="composer-cattachments" type="file" multiple wire:model="composer.attachments" class="hidden"
                   x-on:change.capture="screenPicked($event, @js(AttachmentScreening::rules()))"
                   x-on:livewire-upload-start="uploading++; uploadPct = 0"
                   x-on:livewire-upload-progress="uploadPct = $event.detail.progress; watchUpload(true)"
                   x-on:livewire-upload-finish="uploading = Math.max(0, uploading - 1)"
                   x-on:livewire-upload-error="uploading = Math.max(0, uploading - 1)"
                   x-on:livewire-upload-cancel="uploading = Math.max(0, uploading - 1)"
                   accept=".{{ implode(',.', AttachmentScreening::rules()['accept']) }}"/>

            <div x-data="{ open: false, pos: {} }" x-show="!$data.recording" class="order-2 md:hidden">
                <button type="button" id="composer-tools-trigger"
                        x-on:click="pos = $el.getBoundingClientRect().toJSON(); open = !open"
                        aria-label="ابزارهای بیشتر" title="ابزارهای بیشتر"
                        class="md:hidden flex-shrink-0 w-8 h-8 order-2 rounded-lg flex items-center justify-center transition-all hover:brightness-95 active:scale-90 bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]">
                    <span class="material-symbols-rounded text-[18px]">more_horiz</span>
                </button>
                <template x-teleport="body">
                    <div x-show="open" x-cloak dir="rtl"
                         x-on:click.away="if (!document.getElementById('composer-tools-trigger')?.contains($event.target)) open = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         :style="{ position: 'fixed', bottom: (window.innerHeight - pos.top + 8) + 'px', left: (pos.right + 8) + 'px' }"
                         class="p-1.5 rounded-xl z-40 bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]"
                         role="menu" aria-label="ابزارهای بیشتر">
                        <button type="button" x-on:click="open = false; openMentionPicker()"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                            <span class="material-symbols-rounded text-[16px]">alternate_email</span>
                            <span>اشاره به کاربر</span>
                        </button>
                        <button type="button" x-on:click="open = false; mentionOpen = false; emojiOpen = !emojiOpen"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                            <span class="material-symbols-rounded text-[16px]">sentiment_satisfied</span>
                            <span>ایموجی</span>
                        </button>
                        <button type="button" x-on:click="open = false; document.getElementById('composer-cattachments').click()" class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                            <span class="material-symbols-rounded text-[16px]">attach_file</span>
                            <span>پیوست</span>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</footer>

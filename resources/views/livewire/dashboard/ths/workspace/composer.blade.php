<form wire:key="ths-reply-composer"
      wire:submit.prevent="postReply"
      x-on:attach-busy="uploading = $event.detail.busy"
      x-data="{
          len: 0,
          uploading: false,
          grow(el) { el.style.height = 'auto'; el.style.height = Math.min(120, el.scrollHeight) + 'px'; },
          insertQuick(text) {
              const ta = this.$refs.ta;
              ta.value = (ta.value.trim() ? ta.value.replace(/\s*$/, '') + '\n' : '') + text;
              ta.dispatchEvent(new Event('input', { bubbles: true }));
              ta.focus();
          }
      }"
      x-effect="len = ($wire.replyForm.body || '').length"
      class="max-h-[40vh] flex flex-col gap-1.5 px-4 sm:px-5 pt-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))] bg-[var(--md-sys-color-surface)]">

    @if($this->canReroute || $this->canRelease)
        <div wire:key="ths-quick-replies" class="shrink-0 flex gap-1.5 overflow-x-auto scrollbar-hide" role="group" aria-label="پاسخ سریع">
            @foreach($presenter->quickReplies() as $quick)
                <x-ui.buttons.form type="button" variant="ai" size="sm" data-q="{{ $quick }}" x-on:click="insertQuick($el.dataset.q)" class="shrink-0 whitespace-nowrap">
                    {{ $quick }}
                </x-ui.buttons.form>
            @endforeach
        </div>
    @endif

    @if(count($replyForm->files))
        <div wire:key="ths-reply-staged"
             aria-label="فایل‌های آماده برای ارسال ({{ convertToPersian(count($replyForm->files)) }})"
             class="shrink min-h-[28px] max-h-[76px] overflow-y-auto overscroll-contain custom-scrollbar flex flex-wrap content-start items-center gap-1.5 px-1">
            @foreach($replyForm->files as $i => $file)
                <div wire:key="staged-ths-reply-file-{{ $i }}"
                     class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg max-w-[180px] animate-bubble-in bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)]">
                    @if(str_starts_with($file->getMimeType() ?? '', 'image/'))
                        <img src="{{ $file->temporaryUrl() }}" class="w-4 h-4 rounded object-cover flex-shrink-0" alt="">
                    @else
                        <span class="material-symbols-rounded text-[12px] flex-shrink-0">attach_file</span>
                    @endif
                    <span class="text-[10px] font-bold truncate">{{ $file->getClientOriginalName() }}</span>
                    <button type="button" wire:click="removeReplyAttachment({{ $i }})" aria-label="حذف فایل"
                            class="flex-shrink-0 w-4 h-4 rounded-lg flex items-center justify-center hover:bg-[var(--md-sys-color-error-container)] hover:text-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-surface-variant)] transition-colors">
                        <span class="material-symbols-rounded text-[11px]">close</span>
                    </button>
                </div>
            @endforeach
        </div>
    @endif

    <div class="shrink-0 flex items-center gap-2">
        <textarea x-ref="ta" data-ths-composer dir="rtl"
                  wire:model.defer="replyForm.body"
                  wire:loading.attr="disabled" wire:target="postReply"
                  x-init="$nextTick(() => { grow($el); if (window.matchMedia('(min-width:640px)').matches) $el.focus() })"
                  x-on:input="len = $el.value.length; grow($el)"
                  x-on:keydown.ctrl.enter.prevent="if (!uploading && ($el.value.trim() || $wire.replyForm.files.length)) $el.form.requestSubmit()"
                  x-on:keydown.meta.enter.prevent="if (!uploading && ($el.value.trim() || $wire.replyForm.files.length)) $el.form.requestSubmit()"
                  rows="1" maxlength="4000" placeholder="پاسخ خود را بنویسید..." aria-label="متن پاسخ"
                  class="md3-fill flex-1 min-w-0 rounded-xl border-0 px-3 py-2.5 text-sm resize-none min-h-[40px] max-h-[120px] focus:outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-surface)] disabled:opacity-60"></textarea>

        <x-ui.forms.attach compact wire:model="replyForm.files" title="پیوست"
                           button-class="flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center cursor-pointer transition-all hover:brightness-95 active:scale-90 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-surface-variant)] disabled:opacity-60"
                           :accept="uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text')"
                           :max-kb="config('uploads.document')"
                           :max-files="config('uploads.max_files.reply')"
                           mimes="PDF، Word، Excel، تصویر و Markdown"
                           :files="$replyForm->files"
                           :error="collect($errors->get('replyForm.files*'))->flatten()->all()" />
        <x-ui.buttons.form type="submit" variant="primary" size="icon" loading="postReply" aria-label="ارسال پاسخ" title="ارسال پاسخ"
                x-bind:disabled="uploading || (!$wire.replyForm.body.trim() && !$wire.replyForm.files.length)"
                class="flex-shrink-0">
            <span wire:loading.remove wire:target="postReply" class="material-symbols-rounded text-lg rotate-180">send</span>
        </x-ui.buttons.form>
    </div>

    @error('replyForm.body')
        <p wire:key="ths-reply-error-body" role="alert" class="shrink-0 flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>
            {{ $message }}
        </p>
    @enderror

    @if($this->canReroute || $this->canRelease)
        <p wire:key="ths-reply-note-visible" class="shrink-0 flex items-center gap-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-warning)]">visibility</span>
            درخواست‌دهنده هم این توضیح را می‌بیند.
        </p>
    @endif

    <p x-show="len > 0" x-cloak class="shrink-0 flex items-center justify-between gap-2 px-1 text-[10px] text-[var(--md-sys-color-on-surface-variant)]" aria-live="polite">
        <span class="tabular-nums" :class="len > 3900 ? 'text-[var(--md-sys-color-error)]' : ''" x-text="len.toLocaleString('fa-IR') + ' / ' + (4000).toLocaleString('fa-IR') + ' · ' + (4000 - len).toLocaleString('fa-IR') + ' کاراکتر باقی‌مانده'"></span>
        <span class="hidden sm:inline-flex items-center gap-1.5" aria-hidden="true">
            <kbd class="font-sans font-bold">Ctrl+Enter</kbd> ارسال
            <span class="opacity-40">•</span>
            <kbd class="font-sans font-bold">Shift+Enter</kbd> خط جدید
            <span class="opacity-40">•</span>
            فایل را اینجا بکشید
        </span>
    </p>
</form>

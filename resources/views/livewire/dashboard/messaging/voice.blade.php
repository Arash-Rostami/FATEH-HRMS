<div class="contents">
    <x-ui.buttons.form variant="none" x-show="!recording"
                       x-on:click="startRecording('{{ $inputId }}')" x-bind:disabled="uploading > 0 || sending"
                       x-bind:class="{ '!hidden': $wire.composer.body || $wire.composer.attachments.length > 0 }"
                       class="flex-shrink-0 w-8 h-8 order-3 md:order-4 rounded-lg transition-all hover:brightness-95 active:scale-90 disabled:opacity-50 bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] md:bg-transparent md:hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] md:hover:text-[var(--md-sys-color-primary)]"
                       aria-label="ضبط پیام صوتی" title="ضبط پیام صوتی">
        <span class="material-symbols-rounded text-[18px] md:text-[14px]">mic</span>
        <x-ui.pilot-mark :module="$pilot"/>
    </x-ui.buttons.form>
    <x-ui.buttons.form size="sm-icon" variant="neutral" x-show="recording" x-cloak x-on:click="discardRecording()"
                       class="flex-shrink-0 order-2 md:order-3" aria-label="لغو ضبط" title="لغو ضبط">
        <span class="material-symbols-rounded text-[18px] md:text-[14px]">delete</span>
    </x-ui.buttons.form>
    <span x-show="recording" x-cloak x-text="recordClock()" role="timer"
          class="order-2 md:order-3 text-[11px] font-medium tabular-nums text-[var(--md-sys-color-error)]"></span>
    <x-ui.buttons.form size="sm-icon" variant="danger" x-show="recording" x-cloak x-on:click="stopRecording()"
                       class="flex-shrink-0 order-2 md:order-3" aria-label="پایان ضبط بدون ارسال" title="پایان ضبط بدون ارسال">
        <span class="material-symbols-rounded text-[18px] md:text-[14px] font-fill">stop</span>
    </x-ui.buttons.form>
    <x-ui.buttons.form size="sm-icon" x-show="recording" x-cloak x-on:click="stopRecording(true)"
                       class="flex-shrink-0 order-3 md:order-4" aria-label="ارسال پیام صوتی" title="ارسال پیام صوتی">
        <span class="material-symbols-rounded text-[18px] md:text-[14px] font-fill rotate-180">send</span>
    </x-ui.buttons.form>
</div>

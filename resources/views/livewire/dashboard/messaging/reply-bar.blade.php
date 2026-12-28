<div x-show="replyingTo" style="display: none;"
     class="mx-4 mt-3 flex items-center gap-2.5 px-3 py-2 rounded-t-xl rounded-b-md bg-[var(--md-sys-color-surface-variant)] border-r-2 border-[var(--md-sys-color-primary)]">
    <span class="material-symbols-rounded text-[13px] flex-shrink-0 text-[var(--md-sys-color-primary)]">reply</span>
    <div class="flex-1 min-w-0">
        <p class="text-[10px] font-bold text-[var(--md-sys-color-primary)]" x-text="replyingTo?.sender?.name ?? ''"></p>
        <p class="text-[11px] truncate text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_70%,transparent)]" x-text="replyingTo?.body ?? ''"></p>
    </div>
    <button x-on:click.prevent="cancelReply" aria-label="لغو پاسخ"
            class="w-6 h-6 rounded-lg flex items-center justify-center transition-all hover:brightness-90 active:scale-90 text-[var(--md-sys-color-on-surface-variant)]">
        <span class="material-symbols-rounded text-[14px]">close</span>
    </button>
</div>

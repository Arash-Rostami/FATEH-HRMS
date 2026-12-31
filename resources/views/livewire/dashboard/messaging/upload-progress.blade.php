<span wire:ignore class="sr-only" role="status" aria-live="polite" x-effect="uploadPct; watchUpload(uploading > 0); const t = uploading > 0 ? (uploadPct >= 100 ? 'در حال آماده‌سازی ' : 'در حال بارگذاری ') + ($data.uploadNoun || 'پیوست') : ''; if ($el.textContent !== t) $el.textContent = t"></span>
<div wire:ignore x-show="uploading > 0" x-cloak
     class="mx-4 mt-3 flex flex-col gap-1.5 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-3 py-2">
    <div class="flex items-center gap-2 text-xs tabular-nums text-[var(--md-sys-color-on-surface-variant)]" aria-hidden="true">
        <span class="material-symbols-rounded text-[16px] leading-none" aria-hidden="true" x-text="$data.uploadNoun === 'صدا' ? 'mic' : 'attach_file'">attach_file</span>
        <span x-text="(uploadPct >= 100 ? 'در حال آماده‌سازی ' : 'در حال بارگذاری ') + ($data.uploadNoun || 'پیوست') + (uploadPct > 0 && uploadPct < 100 ? ' · ' + Math.round(uploadPct).toLocaleString('fa-IR') + '٪' : '…')"></span>
    </div>
    <div class="h-1 overflow-hidden rounded-full bg-[var(--md-sys-color-surface-variant)]">
        <div class="h-full rounded-full bg-[var(--md-sys-color-primary)] transition-all duration-300 motion-reduce:transition-none" x-bind:style="{ width: uploadPct + '%' }"></div>
    </div>
</div>

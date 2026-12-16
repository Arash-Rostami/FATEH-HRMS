<x-ui.modals.action
    wire:model="isShareModalOpen"
    title="اشتراک‌گذاری رویداد"
    action="shareEvent"
    content-class="modal-docked"
    confirm-text="اشتراک‌گذاری"
    cancel-text="انصراف"
>
    <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6" dir="rtl">

        <label class="block text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2">همکاران</label>

        <x-dashboard.member-picker wire:key="calendar-share-users" model="shareRecipientIds" :candidates="$this->availableUsers" nameKey="full_name" bulk :dept-options="$this->deptOptions" height="max-h-64" emptyTitle="همکار دیگری برای اشتراک‌گذاری موجود نیست."/>

        @error('share')
        <p class="mt-3 text-xs text-[var(--md-sys-color-error)] animate-pulse">{{ $message }}</p>
        @enderror
    </div>
</x-ui.modals.action>
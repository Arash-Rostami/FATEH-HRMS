<x-ui.modals.action
    wire:model="isForwardOpen"
    wire:key="forward-modal"
    title="بازارسال پیام"
    action="forwardMessage"
    confirm-text="بازارسال"
    cancel-text="انصراف"
    content-class="modal-docked"
    :readonly="(bool) $forwardResultUrl"
>
    <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 space-y-4" dir="rtl">
        @if($isForwardOpen)
            @if($forwardResultUrl)
                <div wire:key="forward-success" class="space-y-4 text-center" role="status">
                    <span class="material-symbols-rounded text-4xl text-[var(--md-sys-color-success)]">check_circle</span>
                    <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">پیام بازارسال شد.</p>
                    <x-ui.buttons.form variant="tonal" icon="forum" wire:navigate :href="$forwardResultUrl">مشاهدهٔ گفتگو</x-ui.buttons.form>
                </div>
            @else
                <div wire:key="forward-form" class="space-y-4">
                    <div class="rounded-xl p-3 bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface)]">
                        <p class="flex items-center gap-1.5 text-xs font-bold mb-2 text-[var(--md-sys-color-on-surface-variant)]">
                            <span class="material-symbols-rounded text-base rotate-180">reply</span>
                            پیش‌نمایش پیام
                        </p>
                        @if(filled($forwardPreview['body'] ?? ''))
                            <p dir="auto" class="text-sm leading-relaxed whitespace-pre-wrap break-words max-h-32 overflow-y-auto">{{ $forwardPreview['body'] }}</p>
                        @endif
                        @foreach($forwardPreview['files'] ?? [] as $file)
                            <p class="flex items-center gap-1.5 mt-2 text-xs min-w-0">
                                <span class="material-symbols-rounded text-base shrink-0">attach_file</span>
                                <span dir="auto" class="truncate">{{ $file }}</span>
                            </p>
                        @endforeach
                    </div>

                    <div>
                        <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2">ارسال به</p>
                        <x-ui.buttons.tab-selector
                            :tabs="[
                                ['id' => 'forward-contact', 'label' => 'پیام‌رسان', 'icon' => 'person', 'alpine' => '$wire.setForwardDestinationType(\'contact\')', 'activeExpr' => '$wire.forwardDestinationType === \'contact\''],
                                ['id' => 'forward-channel', 'label' => 'گروه‌ها', 'icon' => 'group', 'alpine' => '$wire.setForwardDestinationType(\'channel\')', 'activeExpr' => '$wire.forwardDestinationType === \'channel\''],
                            ]"
                            :active-tab="'forward-' . $forwardDestinationType"
                            class="!mb-3"
                        />
                    </div>

                    @php($forwardRows = $this->forwardCandidates)
                    <x-dashboard.member-picker
                        wire:key="forward-destinations-{{ $forwardDestinationType }}"
                        model="forwardDestinationId"
                        mode="single"
                        search-model="forwardSearch"
                        placeholder="جستجوی مخاطب..."
                        :server="true"
                        :candidates="array_slice($forwardRows, 0, $forwardLimit)"
                        :has-more="count($forwardRows) > $forwardLimit"
                        load-more-action="loadMoreForwardDestinations"
                        height="max-h-48"
                        empty-title="مقصدی یافت نشد."
                    />
                    @error('forwardDestinationId')
                        <p wire:key="forward-destination-error" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in" role="alert"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p>
                    @enderror

                    <x-ui.forms.textarea name="forwardNote" wire:model="forwardNote" label="یادداشت همراه پیام (اختیاری)" rows="2" maxlength="500"/>
                    @error('forwardMessage')
                        <p wire:key="forward-message-error" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in" role="alert"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p>
                    @enderror
                </div>
            @endif
        @endif
    </div>
</x-ui.modals.action>

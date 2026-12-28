<x-ui.forms.radio label="گیرندگان" name="shareTarget{{ $sfx ?? '' }}" wire:model.live="shareTarget"
                  :options="['boss' => 'مدیر دپارتمان', 'other' => 'کاربران دیگر']"/>
@if($shareTarget === 'other')
@if(($sfx ?? '') === ($isShareOpen ? 'Modal' : 'Pop'))
    <div wire:key="tasksheet-share-recipient-{{ $sfx ?? '' }}" x-effect="$wire.shareRecipientIds.length && rememberRecipient($wire.shareRecipientIds)">
        <x-dashboard.member-picker model="shareRecipientIds" :limit="10" :candidates="$this->shareCandidates"
                                   placeholder="جستجوی گیرندگان..." height="h-40" empty-title="کاربر فعالی یافت نشد."/>
    </div>
@endif
@else
    <p wire:key="tasksheet-share-manager-{{ $sfx ?? '' }}" class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">
        {{ $this->shareManager ? 'گیرنده: ' . $this->shareManager->name :'مدیر دپارتمان پیدا نشد؛ «کاربران دیگر» را انتخاب کنید.' }}
    </p>
@endif
<p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">پیوند گزارش با اعتبار ۷ روز در اعلان‌های هر گیرنده ثبت می‌شود. برای فرستادن تاریخ‌های دقیق، ابتدا با آیکون تقویم («فیلتر بازه تاریخ») تاریخ شروع و پایان را انتخاب کنید.</p>

<div class="flex flex-wrap items-center gap-2">
    <x-ui.buttons.view-toggle />
    <x-ui.buttons.icon-toggle state="onlySaved" icon="bookmark" title="فقط نشان‌شده‌ها" class="!flex"/>
    <x-ui.buttons.icon-toggle state="showTimeline" icon="timeline" title="نمایش یا پنهان‌کردن نوار تاریخ" x-show="view === 'card'" x-cloak />

    <x-ui.buttons.legend icon="notifications" title="راهنمای نشانگر اعلان" @click="$dispatch('open-modal', { name: 'reports-badge-legend' })"/>
    <x-ui.buttons.legend icon="help" title="راهنمای گزارش‌ها" @click="$dispatch('open-modal', { name: 'reports-legend' })"/>
</div>

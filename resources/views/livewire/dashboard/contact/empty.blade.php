@component('livewire.dashboard.messaging.empty-state', [
    'icon' => 'mark_chat_unread',
    'title' => 'به پیام‌رسان داخلی خوش آمدید',
    'subtitle' => 'از لیست سمت راست یک همکار را انتخاب کنید.',
    'mobileIcon' => 'chat',
    'mobileText' => 'یک مکالمه انتخاب کنید',
])
    @php
        $totalUnread = $this->totalUnread;
        $onlineCount = $this->onlineContactsCount;
        $totalOccasions = $this->totalOccasions;
    @endphp

    <x-ui.stats-strip :items="[
        ['icon' => 'groups', 'label' => 'همکاران', 'value' => $this->totalStaff ?? 0],
        ['icon' => 'bolt', 'label' => 'آنلاین', 'value' => $onlineCount],
        ['icon' => 'mark_chat_unread', 'label' => 'خوانده‌نشده', 'value' => $totalUnread],
        ['icon' => 'celebration', 'label' => 'رویدادها', 'value' => $totalOccasions],
    ]"/>
@endcomponent

@component('livewire.dashboard.messaging.empty-state', [
    'icon' => 'campaign',
    'title' => 'به گروه‌ها خوش آمدید',
    'subtitle' => 'از لیست سمت راست یک گروه را انتخاب کنید یا گروه‌های عمومی را جستجو کنید.',
    'mobileIcon' => 'campaign',
    'mobileText' => 'یک گروه انتخاب کنید',
])
    @php
        $totalChannels = $this->myChannelsSummary['total'];
        $totalUnread = $this->totalUnread;
    @endphp

    <x-ui.stats-strip width="max-w-md" label="آمار و وضعیت گروه‌ها" :items="[
        ['icon' => 'campaign', 'label' => 'گروه‌ها', 'value' => $totalChannels],
        ['icon' => 'mark_chat_unread', 'label' => 'خوانده‌نشده', 'value' => $totalUnread],
    ]"/>
@endcomponent

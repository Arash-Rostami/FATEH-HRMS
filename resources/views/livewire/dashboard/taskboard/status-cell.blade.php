<div class="flex items-center gap-1.5">
    @if($canEdit)
        <div wire:key="{{ $kp }}-status-edit" class="contents">
            <x-ui.modals.popover alignment="top-0 right-0 origin-top-right">
                <x-slot:trigger>
                    <span class="{{ $statusChip }} cursor-pointer hover:brightness-110 active:scale-95 transition" title="تغییر وضعیت">
                        <span class="material-symbols-rounded text-[12px]">{{ $statusCfg['tabIcon'] }}</span>
                        <span>{{ $statusCfg['title'] }}</span>
                        <span class="material-symbols-rounded text-[12px]">expand_more</span>
                    </span>
                </x-slot:trigger>
                <x-slot:content>
                    @foreach($columns as $col)
                        <x-ui.modals.popover-item wire:key="{{ $kp }}-status-{{ $col }}" :icon="$config[$col]['tabIcon']" :label="$config[$col]['title']" :last="$loop->last"
                                                  wire:click="updateTaskStatus({{ $taskId }}, '{{ $col }}', '{{ $task['version'] }}')"/>
                    @endforeach
                </x-slot:content>
            </x-ui.modals.popover>
        </div>
    @else
        <span wire:key="{{ $kp }}-status-readonly" class="{{ $statusChip }}" title="{{ $statusCfg['title'] }}">
            <span class="material-symbols-rounded text-[12px]">{{ $statusCfg['tabIcon'] }}</span>
            <span>{{ $statusCfg['title'] }}</span>
        </span>
    @endif
    @if($m['isPendingApproval'])
        <span wire:key="{{ $kp }}-pending-approval" class="{{ $c['cb'] }} {{ $c['tone']['sec'] }}" title="وظیفه انجام‌شده است و منتظر تأیید مدیر پروژه می‌ماند.{{ $m['lastTouchedBy'] ? ' ویرایش توسط ' . $m['lastTouchedBy']['user_name'] . ' · ' . $m['lastTouchedBy']['ago'] : '' }}">
            <span class="material-symbols-rounded text-[12px]">verified_user</span>
            <span>منتظر تأیید</span>
        </span>
    @endif
</div>

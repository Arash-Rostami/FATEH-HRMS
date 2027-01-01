@use('App\Enums\ReservationStatus')
@php($data = $this->dailyData)
<div wire:key="reservation-daily-list" class="flex flex-col gap-5 p-4">
    <div wire:key="reservation-daily-skeleton" wire:loading.block wire:target="setDailyQuick,shiftDaily,applyDailyRange,clearDailyRange,daily.type,daily.mine,daily.search" class="hidden">
        <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="5" />
    </div>
    @if($data['groups'] !== [])
        <x-ui.table wire:key="reservation-daily-table" wire:loading.remove wire:target="setDailyQuick,shiftDaily,applyDailyRange,clearDailyRange,daily.type,daily.mine,daily.search" cardClass="relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
            <x-slot:head>
                <tr>
                    <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">مورد رزرو</th>
                    <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">همکار</th>
                    <th class="hidden whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold md:table-cell">زمان</th>
                    <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">ارتباط</th>
                </tr>
            </x-slot:head>

            @foreach($data['groups'] as $group)
                <tr wire:key="reservation-daily-day-{{ $group['key'] }}" class="bg-[var(--md-sys-color-surface)]">
                    <td colspan="4" class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-2">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">event</span>
                            <span class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ $group['heading'] }}</span>
                            <x-ui.badge class="whitespace-nowrap">{{ convertToPersian((string) count($group['rows'])) }} رزرو</x-ui.badge>
                        </div>
                    </td>
                </tr>

                @foreach($group['rows'] as $row)
                    @php($resource = $row['resource'])
                    <tr wire:key="reservation-daily-row-{{ $row['reservation']->id }}" class="transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">
                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle">
                            <div class="flex items-center gap-3">
                                @if($row['image'])
                                    <a href="{{ $row['image'] }}"
                                            data-type="image"
                                            data-fancybox="reservation-daily-{{ $row['reservation']->id }}"
                                            data-caption="{{ $resource->name }}"
                                            aria-label="مشاهده تصویر {{ $resource->name }}"
                                            title="مشاهده تصویر"
                                            class="group/img relative h-10 w-10 shrink-0 overflow-hidden rounded-xl bg-[var(--md-sys-color-surface-container-high)] transition">
                                        <img src="{{ $row['image'] }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover/img:opacity-100">
                                            <span class="material-symbols-rounded text-[18px] text-white">zoom_in</span>
                                        </span>
                                    </a>
                                @else
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--md-sys-color-surface-container-high)]">
                                        <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]">{{ $row['type']?->getMaterialIcon() ?? 'category' }}</span>
                                    </div>
                                @endif
                                <div class="flex min-w-0 flex-col">
                                    <span class="truncate text-[13px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $resource->name }}</span>
                                    <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $row['type']?->getLabel() ?? $resource->type }}</span>
                                    <span class="mt-0.5 text-[11px] font-bold text-[var(--md-sys-color-on-surface)] md:hidden">{{ $row['time'] }}</span>
                                    @if($row['reservation']->status === ReservationStatus::Released->value)
                                        <x-ui.badge variant="warning" compact class="mt-1 w-fit md:hidden">آزادشده</x-ui.badge>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle">
                            @if($row['person'])
                                <div class="flex items-center gap-3">
                                    <x-dashboard.user-avatar :user="$row['person']" size="sm" />
                                    <div class="flex min-w-0 flex-col">
                                        <span class="truncate text-[13px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $row['person']->name }}</span>
                                        @if($row['dept'])
                                            <span class="truncate text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $row['dept'] }}</span>
                                        @endif
                                    </div>
                                    @if($row['mine'])
                                        <x-ui.badge variant="info" class="whitespace-nowrap">رزرو شما</x-ui.badge>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-[var(--md-sys-color-on-surface-variant)]">{{ $row['anonymous'] }}</span>
                            @endif
                        </td>

                        <td class="hidden whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle md:table-cell">
                            <div class="flex flex-col items-start gap-1">
                                <span class="text-[13px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $row['time'] }}</span>
                                @if($row['reservation']->status === ReservationStatus::Released->value)
                                    <x-ui.badge variant="warning" class="whitespace-nowrap">آزادشده</x-ui.badge>
                                @endif
                            </div>
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                            @if($row['contact'])
                                <x-ui.modals.popover alignment="bottom-full left-0 origin-bottom-left">
                                    <x-slot:trigger>
                                        <x-ui.buttons.form variant="tonal" size="sm" icon="forum">ارتباط</x-ui.buttons.form>
                                    </x-slot:trigger>
                                    <x-slot:content>
                                        <div class="px-4 pb-0.5 pt-2">
                                            <x-ui.badge variant="info" compact>تماس یا پیام شخصی</x-ui.badge>
                                        </div>
                                        <x-ui.modals.popover-item icon="chat" label="پیام در چت" :href="$row['contact']['chatUrl']" />
                                        @if($row['contact']['extTel'])
                                            <x-ui.modals.popover-item icon="dialpad" label="تماس با داخلی" :href="'tel:'.$row['contact']['extTel']" />
                                        @endif
                                        @if($row['contact']['mobileTel'])
                                            <x-ui.modals.popover-item icon="call" label="تماس با موبایل" :href="'tel:'.$row['contact']['mobileTel']" />
                                        @endif
                                        <div class="px-4 pb-0.5 pt-2">
                                            <x-ui.badge variant="warning" compact>ارسال پیام آماده</x-ui.badge>
                                        </div>
                                        @php($urgentSms = $row['contact']['mobileTel'] && ! tenantOff('notify:sms'))
                                        @foreach($data['presets'] as $key => $preset)
                                            <x-ui.modals.popover-item wire:key="reservation-daily-preset-{{ $row['reservation']->id }}-{{ $key }}" :icon="$preset['icon']" :label="$preset['label']" :last="$loop->last && ! $urgentSms" wire:click="reachOut({{ $row['reservation']->id }}, '{{ $key }}')" wire:loading.attr="disabled" wire:target="reachOut,reachOutSms" />
                                        @endforeach
                                        @if($urgentSms)
                                            <x-ui.modals.popover-item wire:key="reservation-daily-sms-{{ $row['reservation']->id }}" icon="sms" label="درخواست جابه‌جایی با پیامک" :last="true" wire:click="reachOutSms({{ $row['reservation']->id }})" wire:loading.attr="disabled" wire:target="reachOut,reachOutSms" />
                                        @endif
                                    </x-slot:content>
                                </x-ui.modals.popover>
                            @else
                                <span class="text-xs text-[var(--md-sys-color-on-surface-variant)]">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </x-ui.table>
    @else
        <div wire:key="reservation-daily-empty" class="contents">
            <x-ui.empty icon="event_busy" title="رزروی در این بازه پیدا نشد" description="بازه، نوع مورد رزرو یا عبارت جستجو را عوض کنید." />
        </div>
    @endif
</div>

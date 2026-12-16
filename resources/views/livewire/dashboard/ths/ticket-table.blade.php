<div :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">
<x-ui.table
    cardClass="relative min-h-[300px] overflow-hidden bg-[var(--md-sys-color-surface)] rounded-2xl shadow-sm"
    wrapClass="overflow-x-auto w-full"
    tableClass="ths-ticket-table min-w-full text-sm text-right whitespace-nowrap lg:whitespace-normal text-[var(--md-sys-color-on-surface)]"
    theadClass="bg-[var(--md-sys-color-surface-container-low)] text-[var(--md-sys-color-on-surface-variant)] uppercase font-medium text-xs border-b border-[var(--md-sys-color-outline-variant)]"
    tbodyClass="divide-y divide-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface)]"
>
    <x-slot:head>
        <tr>
            <th scope="col" class="px-6 py-4 rounded-tr-lg"><x-ui.table.sort-label column="created" :sort="$sort" :sortDir="$sortDir" :enabled="$listFilter !== 'actionable'">شناسه / تاریخ</x-ui.table.sort-label></th>
            <th scope="col" data-col="status" class="px-6 py-4">وضعیت</th>
            <th scope="col" data-col="domain" class="px-6 py-4 hidden md:table-cell">حوزه درخواست</th>
            <th scope="col" class="px-6 py-4 hidden sm:table-cell lg:w-1/4"><x-ui.table.sort-label column="subject" :sort="$sort" :sortDir="$sortDir" :enabled="$listFilter !== 'actionable'">موضوع</x-ui.table.sort-label></th>
            <th scope="col" data-col="requester" class="px-6 py-4 hidden lg:table-cell">درخواست‌دهنده</th>
            <th scope="col" data-col="assignee" class="px-6 py-4 hidden lg:table-cell">مسئول</th>
            <th scope="col" class="px-6 py-4 text-center rounded-tl-lg">
                <x-ui.table.tools wire:key="ths-actions-toolbar">
                    <x-ui.table.density-toggle/>
                    @if($listFilter !== 'actionable')
                        <div wire:key="ths-sort" class="contents">
                            <x-ui.table.sort-popover :options="['created' => 'تاریخ ثبت', 'subject' => 'موضوع', 'status' => 'وضعیت', 'priority' => 'اولویت']"
                                                     :sort="$sort" :sortDir="$sortDir" :isDefault="$sort === 'created' && $sortDir === 'desc'"/>
                        </div>
                    @endif
                    <x-ui.table.col-toggle scope="ths" :columns="['status' => 'وضعیت', 'domain' => 'حوزه درخواست', 'requester' => 'درخواست‌دهنده', 'assignee' => 'مسئول']" />
                    @if($listFilter !== 'actionable')
                        <div wire:key="ths-date-span" class="contents">
                            <x-ui.forms.date-span-popover :active="$this->dateSpanActive()" :currentBasis="$dateBasis"/>
                        </div>
                    @endif
                </x-ui.table.tools>
            </th>
        </tr>
    </x-slot:head>

    @forelse($tickets as $ticket)
        @include('livewire.dashboard.ths.ticket-table-row')
    @empty
        <tr wire:key="ths-empty-row">
            <td colspan="7" class="px-6 py-12">
                @if($listFilter === 'actionable')
                    <div wire:key="ths-empty-actionable" class="contents">
                        <x-ui.empty icon="task_alt" title="فعلاً تیکتی برای پیگیری ندارید" description="تیکت‌های بازِ واحد شما یا تیکت‌های محول‌شده به شما اینجا نمایش داده می‌شوند." variant="list" />
                    </div>
                @elseif($listFilter === 'department')
                    <div wire:key="ths-empty-department" class="contents">
                        <x-ui.empty icon="inbox" title="تیکتی برای واحد شما یافت نشد" variant="list" />
                    </div>
                @elseif($this->dateSpanActive())
                    <div wire:key="ths-empty-datespan" class="contents">
                        <x-ui.empty icon="event_busy"
                                    title="تیکتی در این بازه تاریخ یافت نشد"
                                    description="فیلتر بازه تاریخ فعال است"
                                    variant="filtered" />

                        <div class="mt-3 flex justify-center">
                            <x-ui.buttons.form variant="tonal" size="sm" icon="event_available" wire:click="clearDateSpan" loading="clearDateSpan">
                                حذف فیلتر تاریخ
                            </x-ui.buttons.form>
                        </div>
                    </div>
                @elseif($ticketSearch !== '' || $statusFilter !== 'all')
                    <div wire:key="ths-empty-filtered" class="contents">
                        <x-ui.empty icon="search_off" title="تیکتی با این فیلتر یافت نشد" description="جستجو یا وضعیت انتخاب‌شده را تغییر دهید." variant="filtered" />

                        <div class="mt-3 flex justify-center">
                            <x-ui.buttons.form variant="tonal" size="sm" icon="filter_alt_off" x-on:click="$wire.$set('ticketSearch', '', false); $wire.$set('statusFilter', 'all')">
                                پاک‌کردن فیلترها
                            </x-ui.buttons.form>
                        </div>
                    </div>
                @else
                    <div wire:key="ths-empty-none" class="contents">
                        <x-ui.empty icon="inbox" title="هیچ تیکتی یافت نشد" description="درخواست‌های ارسالی شما در اینجا نمایش داده می‌شوند." variant="list" />
                    </div>
                @endif
            </td>
        </tr>
    @endforelse
</x-ui.table>
</div>

@if($tickets->hasMorePages())
    <x-ui.buttons.load-more page wire:key="ths-load-more" action="loadMore" />
@endif

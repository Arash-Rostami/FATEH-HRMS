<div class="space-y-5 animate-[fade-in_0.4s_ease-out]" dir="rtl">

    <x-ui.buttons.tab-selector
        :tabs="[
            ['id' => 'ths', 'icon' => 'support_agent', 'label' => 'تیکت‌های من'],
            ['id' => 'support', 'icon' => 'support', 'label' => 'پشتیبانی و بازخورد'],
        ]"
        :active-tab="$activeSection"
        class="!mb-0"
    />

    @if($activeSection === 'ths')
    <div wire:key="profile-tickets-section-ths" class="space-y-5 mt-5">
    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">شناسه</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">موضوع</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">وضعیت</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold hidden lg:table-cell">مسئول</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold hidden sm:table-cell">پاسخ‌ها</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold hidden md:table-cell">تاریخ</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">اقدام</th>
            </tr>
        </x-slot:head>

        @forelse($this->tickets as $ticket)
                    @php($stat = $presenter->statusMeta($ticket->status))
                    <tr wire:key="profile-ticket-{{ $ticket->id }}" class="transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">
                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle font-mono text-[13px] text-[var(--md-sys-color-on-surface)]" dir="ltr">
                            {{ $presenter->formatId($ticket->toArray()) }}
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle">
                            <span class="block truncate max-w-[220px] font-medium text-[13px] text-[var(--md-sys-color-on-surface)]"
                                  title="{{ $ticket->request_subject }}">
                                {{ Str::limit($ticket->request_subject, 40) }}
                            </span>
                        </td>

                        <td data-col="status" class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                            @if($stat)
                                <div dir="ltr" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold tracking-wide whitespace-nowrap {{ $stat['textColor'] }} {{ $stat['bg'] }}">
                                    <span class="material-symbols-rounded text-[14px] {{ $stat['pulse'] ? 'animate-pulse' : '' }} {{ $stat['spin'] ? 'animate-spin' : '' }}">{{ $stat['icon'] }}</span>
                                    {{ $stat['title'] }}
                                </div>
                            @endif
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 hidden lg:table-cell text-start align-middle text-[13px] text-[var(--md-sys-color-on-surface-variant)]">
                            {{ $ticket->assignee?->name ?? '—' }}
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 hidden sm:table-cell text-center align-middle text-[13px] text-[var(--md-sys-color-on-surface-variant)]">
                            {{ convertToPersian($ticket->replies_count) }}
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 hidden md:table-cell text-start align-middle text-[13px] text-[var(--md-sys-color-on-surface-variant)]" dir="ltr">
                            {{ toJalali($ticket->created_at, 'j F Y') }}
                        </td>

                        <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                            <x-ui.buttons.form :href="route('ths', ['open' => $ticket->id])" wire:navigate variant="ghost" size="sm-icon" icon="visibility" title="باز کردن تیکت" aria-label="باز کردن تیکت"/>
                        </td>
                    </tr>
                @empty
                    <tr wire:key="profile-tickets-empty-row">
                        <td colspan="7" class="py-12">
                            <div wire:key="profile-tickets-empty" class="contents">
                                <x-ui.empty icon="support_agent" title="تیکتی ثبت نشده"
                                            description="تیکت‌هایی که در «تیکتینگ» ثبت می‌کنید، اینجا نمایش داده می‌شوند."
                                            variant="list"/>
                            </div>
                        </td>
                    </tr>
        @endforelse
    </x-ui.table>

    @if($this->tickets->hasMorePages())
        <x-ui.buttons.load-more page wire:key="profile-tickets-load-more" action="loadMore" />
    @endif
    </div>
    @endif

    @if($activeSection === 'support')
    <div wire:key="profile-tickets-section-support" class="space-y-5 mt-5">
    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">نوع</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">عنوان</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">وضعیت</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold hidden md:table-cell">تاریخ</th>
                <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">پاسخ</th>
            </tr>
        </x-slot:head>

        @forelse($this->supportRequests as $item)
            @php($type = $supportPresenter->typeMeta($item->type))
            @php($stat = $supportPresenter->statusMeta($item->status))
            <tr wire:key="profile-support-{{ $item->id }}" class="transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">
                <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle">
                    <span dir="ltr" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold tracking-wide whitespace-nowrap" style="background: color-mix(in srgb, {{ $type['color'] }} 15%, transparent); color: {{ $type['color'] }};">
                        <span class="material-symbols-rounded text-[13px]">{{ $type['icon'] }}</span>
                        {{ $type['label'] }}
                    </span>
                </td>

                <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle max-w-[280px]">
                    <span class="block truncate font-medium text-[13px] text-[var(--md-sys-color-on-surface)]" title="{{ $item->title }}">{{ $item->title }}</span>
                    @if(filled($item->response))
                        <span class="flex items-center gap-1 text-[11px] mt-1" style="color: {{ $stat['responseColor'] }};">
                            <span class="material-symbols-rounded text-[13px]">{{ $stat['responseIcon'] }}</span>
                            پاسخ داده شده
                        </span>
                    @endif
                </td>

                <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                    <span dir="ltr" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold tracking-wide whitespace-nowrap" style="background: color-mix(in srgb, {{ $stat['color'] }} 15%, transparent); color: {{ $stat['color'] }};">
                        <span class="material-symbols-rounded text-[14px]">{{ $stat['icon'] }}</span>
                        {{ $stat['label'] }}
                    </span>
                </td>

                <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 hidden md:table-cell text-start align-middle text-[13px] text-[var(--md-sys-color-on-surface-variant)]" dir="ltr">
                    {{ toJalali($item->created_at, 'j F Y') }}
                </td>

                <td class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle max-w-[220px]">
                    @if(filled($item->response))
                        <span class="block text-[12px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)] line-clamp-2" title="{{ $item->response }}">{{ $item->response }}</span>
                    @else
                        <span class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] opacity-60">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr wire:key="profile-support-empty-row">
                <td colspan="5" class="py-12">
                    <div wire:key="profile-support-empty" class="contents">
                        <x-ui.empty icon="inbox" title="درخواستی ثبت نشده"
                                    description="درخواست‌ها، پیشنهادها و گزارش خطاهایی که در «پشتیبانی و بازخورد» ثبت کرده‌اید، اینجا دیده می‌شوند."
                                    variant="list"/>
                    </div>
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    @if($this->supportRequests->hasMorePages())
        <x-ui.buttons.load-more page wire:key="profile-support-load-more" action="loadMoreSupport" />
    @endif
    </div>
    @endif
</div>

<div class="relative">
    <x-ui.table tableClass="dms-doc-table min-w-full w-full border-separate border-spacing-0 text-sm">
        <x-slot:head>
                <tr>
                    <th data-col="title" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-right font-bold first:rounded-tr-2xl">
                        <div class="flex items-center justify-start gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">description</span>
                            <x-ui.table.sort-label column="title" :sort="$sort" :sortDir="$sortDir">عنوان سند</x-ui.table.sort-label>
                        </div>
                    </th>

                    <th data-col="code" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">
                        <div class="flex items-center justify-center gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">tag</span>
                            <x-ui.table.sort-label column="code" :sort="$sort" :sortDir="$sortDir">نسخه</x-ui.table.sort-label>
                        </div>
                    </th>

                    <th data-col="dept" class="max-w-xs whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-right font-bold">
                        <div class="flex items-center justify-start gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">group</span>
                            <span>واحد(های) ذی نفع</span>
                        </div>
                    </th>

                    <th data-col="status" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">
                        <div class="flex items-center justify-center gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">info</span>
                            <span>وضعیت</span>
                        </div>
                    </th>

                    <th data-col="details" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-right font-bold">
                        <div class="flex items-center justify-start gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">list</span>
                            <span>جزییات</span>
                        </div>
                    </th>

                    <th data-col="desc" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-right font-bold">
                        <div class="flex items-center justify-start gap-1.5">
                            <span class="material-symbols-rounded text-[18px]">comment</span>
                            <span>توضیحات</span>
                        </div>
                    </th>

                    <th data-col="action" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold last:rounded-tl-2xl">
                        @include('livewire.dashboard.dms.toolbar')
                    </th>
                </tr>
        </x-slot:head>

                @forelse($this->docs as $doc)
                    @php
                        $r = $this->presenter->rowState($doc, $this->confirmedDocs, $this->readDocs, $this->readCounts);
                        $isConfirmed = $r['isConfirmed'];
                        $isRead = $r['isRead'];
                        $cat = $r['cat'];
                        $extraDetails = $r['extraDetails'];
                        $cleanTitle = $r['cleanTitle'];
                        $statusColor = $r['statusColor'];
                        $deptLabels = $r['deptLabels'];
                        $readCount = $r['readCount'];
                    @endphp

                    <tr wire:key="dms-doc-{{ $doc->id }}"
                        data-rf="dms-{{ $doc->id }}"
                        data-doc-id="{{ $doc->id }}"
                        data-doc-title="{{ $cleanTitle }}"
                        class="group transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">

                        <td data-col="title" class="relative min-w-[240px] border-b border-[var(--md-sys-color-outline-variant)] pb-2 pl-14 pr-1.5 pt-2 text-right align-top"
                            style="box-shadow: inset -3px 0 0 0 {{ $statusColor }};">

                            <div class="absolute right-0 top-0 z-20 cursor-help pr-1 transition-transform duration-200 group-hover:scale-105">
                                @if (!$isConfirmed)
                                    <div wire:key="dms-icon-unconfirmed" class="flex h-10 w-10 animate-pulse items-center justify-center rounded-bl-xl bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]" title="نیازمند تأیید دریافت">
                                        <span class="material-symbols-rounded text-[20px]">edit_document</span>
                                    </div>
                                @elseif ($isConfirmed && !$isRead)
                                    <div wire:key="dms-icon-unread" class="flex h-10 w-10 animate-pulse items-center justify-center rounded-bl-xl bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]" title="نیازمند تأیید مطالعه">
                                        <span class="material-symbols-rounded text-[20px]">menu_book</span>
                                    </div>
                                @else
                                    <div wire:key="dms-icon-read" class="flex h-10 w-10 items-center justify-center rounded-bl-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]" title="مطالعه شده">
                                        <span class="material-symbols-rounded text-[20px]">check_circle</span>
                                    </div>
                                @endif
                            </div>

                            <div class="relative z-10 flex flex-col items-start gap-1.5 pr-12">
                                    <span title="{{ 'ایجاد: ' . toJalali($doc->created_at, 'j F Y') . ' · به‌روزرسانی: ' . toJalali($doc->updated_at, 'j F Y') }}"
                                          class="block cursor-help text-base font-bold leading-relaxed text-[var(--md-sys-color-on-surface)] transition-colors hover:text-[var(--md-sys-color-primary)]">
                                        {{ $cleanTitle }}
                                    </span>

                                <div class="flex flex-wrap gap-1.5">
                                    @if($cat)
                                        <div wire:key="dms-row-cat" class="contents">
                                            <button type="button"
                                                    title="نمایش برچسب‌های مشابه"
                                                    wire:click="$set('search', @js($cat))"
                                                    class="inline-flex w-max cursor-pointer items-center gap-1 rounded-lg bg-[var(--md-sys-color-secondary-container)] px-2.5 py-1 text-[11px] font-medium text-[var(--md-sys-color-on-secondary-container)] transition-opacity hover:opacity-80">
                                                <span class="material-symbols-rounded text-[12px]">sell</span>
                                                {{ $cat }}
                                            </button>
                                        </div>
                                    @endif

                                    @if(is_array($doc->tags))
                                        <div wire:key="dms-row-tags" class="contents">
                                            @foreach($doc->tags as $key => $tagVal)
                                                @foreach((array) $tagVal as $tag)
                                                    <button type="button"
                                                            title="نمایش برچسب‌های مشابه"
                                                            wire:click="$set('activeFilter', [@js(strtolower($key) . '|' . $tag)])"
                                                            class="inline-flex w-max cursor-pointer items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] transition-opacity hover:opacity-80 bg-[var(--md-sys-color-surface-container-highest)]">
                                                        <span class="material-symbols-rounded !text-[12px]">tag</span>
                                                        {{ $tag }}
                                                    </button>
                                                @endforeach
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td data-col="code" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle font-mono text-[var(--md-sys-color-on-surface-variant)]" dir="ltr">
                            @php
                                $versionPopover = $this->presenter->versionPopover($doc);
                            @endphp
                            @if($versionPopover)
                                <div wire:key="dms-version-popover" class="flex flex-col items-center">
                                    <x-ui.modals.popover alignment="top-full left-0 origin-top-left" width="w-56">
                                        <x-slot:trigger>
                                            <button type="button"
                                                    class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] whitespace-nowrap transition-colors hover:brightness-95 bg-[var(--md-sys-color-surface-container-highest)]"
                                                    title="تاریخ ایجاد و به‌روزرسانی">
                                                <span>{{ $doc->code ? $doc->code . ' - ' : '' }}{{ $doc->version ?? 'ندارد' }}</span>
                                                <span class="material-symbols-rounded text-[12px] opacity-60 transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                                            </button>
                                        </x-slot:trigger>
                                        <x-slot:content>
                                            <div class="flex flex-col gap-1.5 px-3 py-2 text-right text-[11px] font-sans text-[var(--md-sys-color-on-surface-variant)]">
                                                @if($doc->created_at)
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-primary)]">add_circle</span>
                                                        <span>ایجاد: {{ toJalali($doc->created_at, 'j F Y') }}</span>
                                                    </div>
                                                @endif
                                                @if($doc->updated_at)
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-tertiary)]">update</span>
                                                        <span>به‌روزرسانی: {{ toJalali($doc->updated_at, 'j F Y') }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </x-slot:content>
                                    </x-ui.modals.popover>
                                </div>
                            @else
                                <span wire:key="dms-version-plain" class="rounded-lg px-2.5 py-1 bg-[var(--md-sys-color-surface-container-highest)]">
                                    {{ $doc->code ? $doc->code . ' - ' : '' }}{{ $doc->version ?? 'ندارد' }}
                                </span>
                            @endif
                        </td>

                        <td data-col="dept" class="max-w-[150px] border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-right align-middle">
                            <div class="truncate text-xs font-medium leading-relaxed text-[var(--md-sys-color-on-surface-variant)]"
                                 title="{{ $deptLabels ?: 'بدون مالک' }}">
                                {{ $deptLabels ?: ' فردی (جدا از واحد)' }}
                            </div>
                        </td>

                        <td data-col="status" class="cursor-help border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                                <span title="{{ $doc->getStatusInFarsi() }}"
                                      class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--md-sys-color-surface-container-highest)] text-lg transition-colors hover:bg-[var(--md-sys-color-surface-container-high)]">
                                    {!! $doc->getStatusIcon() ?? '-' !!}
                                </span>
                        </td>

                        <td data-col="details" class="min-w-[150px] border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-right align-middle">
                            @if($extraDetails->count() > 0)
                                <div wire:key="dms-details-popover" class="flex flex-col items-start">
                                    <x-ui.modals.popover alignment="top-full right-0 origin-top-right" width="w-64">
                                        <x-slot:trigger>
                                            <button type="button"
                                                    title="نمایش جزئیات"
                                                    class="inline-flex w-max items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:brightness-95 bg-[var(--md-sys-color-surface-container-highest)]">
                                                <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-primary)]">list</span>
                                                <span>جزییات</span>
                                                <span class="rounded-lg bg-[var(--md-sys-color-primary-container)] px-2 py-0.5 text-[10px] font-bold text-[var(--md-sys-color-on-primary-container)]">{{ convertToPersian($extraDetails->count()) }}</span>
                                                <span class="material-symbols-rounded text-[12px] opacity-60 transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                                            </button>
                                        </x-slot:trigger>
                                        <x-slot:content>
                                            <div class="flex flex-col gap-1.5 px-3 py-2 text-xs">
                                                @foreach($extraDetails as $key => $value)
                                                    <div class="flex items-center gap-2">
                                                        <x-ui.badge variant="info" class="whitespace-nowrap">{{ $key }}</x-ui.badge>
                                                        <span class="truncate font-medium text-[var(--md-sys-color-on-surface-variant)]" title="{{ $value }}">{{ $value }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </x-slot:content>
                                    </x-ui.modals.popover>
                                </div>
                            @else
                                <div wire:key="dms-details-empty" class="flex flex-col gap-1.5 text-xs">
                                    <span class="text-[11px] italic text-[var(--md-sys-color-outline)]">بدون جزییات</span>
                                </div>
                            @endif
                        </td>

                        <td data-col="desc" class="min-w-[180px] border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-right align-middle text-xs text-[var(--md-sys-color-on-surface-variant)]">
                            <div class="flex flex-col gap-2">
                                @if ($doc->file)
                                    <div wire:key="dms-row-file" class="contents">
                                    @php
                                        $renditions = $doc->renditions();
                                        $primaryIcon = $this->presenter->extensionIcon(pathinfo($doc->file, PATHINFO_EXTENSION));
                                    @endphp

                                    @if ($isConfirmed)
                                        @if (count($renditions) > 1)
                                            <div wire:key="dms-renditions-popover" class="flex flex-col items-start">
                                                <x-ui.modals.popover alignment="top-full right-0 origin-top-right" width="w-56">
                                                    <x-slot:trigger>
                                                        <button type="button"
                                                                title="نمایش نسخه‌ها"
                                                                class="inline-flex w-max items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:brightness-95 bg-[var(--md-sys-color-surface-container-highest)]">
                                                            <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-primary)]">file_present</span>
                                                            <span>نسخه‌های سند</span>
                                                            <span class="rounded-lg bg-[var(--md-sys-color-primary-container)] px-2 py-0.5 text-[10px] font-bold text-[var(--md-sys-color-on-primary-container)]">{{ convertToPersian(count($renditions)) }}</span>
                                                            <span class="material-symbols-rounded text-[12px] opacity-60 transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                                                        </button>
                                                    </x-slot:trigger>
                                                    <x-slot:content>
                                                        @foreach ($renditions as $rendition)
                                                            @php
                                                                $ri = $this->presenter->renditionData($rendition, $doc->file);
                                                            @endphp
                                                            <a href="{{ $ri['route'] }}"
                                                               target="_blank"
                                                               wire:loading.class="pointer-events-none" wire:target="incrementRead({{ $doc->id }})"
                                                               wire:click="incrementRead({{ $doc->id }})"
                                                               x-on:click="recordClick({ id: '{{ $doc->id }}', title: @js($cleanTitle), url: $el.href })"
                                                               class="flex w-full items-center gap-2 px-3 py-1.5 text-right transition-colors hover:bg-[var(--md-sys-color-primary)]/10">
                                                                <span class="material-symbols-rounded text-[16px] {{ $ri['text'] }}">{{ $ri['icon'] }}</span>
                                                                <span class="flex-1 text-[11px] font-semibold text-[var(--md-sys-color-on-surface)]">{{ $ri['label'] }}</span>
                                                                <span class="text-[9px] font-mono uppercase text-[var(--md-sys-color-on-surface-variant)]/70" dir="ltr">{{ $rendition['ext'] ?: '—' }}</span>
                                                            </a>
                                                        @endforeach
                                                    </x-slot:content>
                                                </x-ui.modals.popover>
                                            </div>
                                        @else
                                            <a wire:key="dms-rendition-link" href="{{ route('dms.file',$doc->file) }}"
                                               target="_blank"
                                               wire:loading.class="pointer-events-none" wire:target="incrementRead({{ $doc->id }})"
                                               wire:click="incrementRead({{ $doc->id }})"
                                               x-on:click="recordClick({ id: $el.closest('tr').dataset.docId, title: $el.closest('tr').dataset.docTitle, url: $el.href })"
                                               class="inline-flex w-max items-center gap-1.5 rounded-lg px-2.5 py-1 transition-opacity duration-200 hover:opacity-80 {{ $primaryIcon['bg'] }} {{ $primaryIcon['text'] }}">
                                                <span class="material-symbols-rounded text-[15px]">{{ $primaryIcon['icon'] }}</span>
                                                <span class="text-[11px] font-semibold">{{ $primaryIcon['label'] }}</span>
                                            </a>
                                        @endif
                                    @else
                                        <div wire:key="dms-rendition-locked" class="inline-flex w-max items-center gap-1.5 rounded-lg px-2.5 py-1 {{ $primaryIcon['bg'] }} {{ $primaryIcon['text'] }}">
                                            <span class="material-symbols-rounded text-[15px]">{{ $primaryIcon['icon'] }}</span>
                                            <span class="text-[11px] font-semibold">{{ $primaryIcon['label'] }}</span>
                                        </div>
                                    @endif
                                    </div>
                                @endif

                                @if(!empty($doc->revision))
                                    <div wire:key="dms-revision-popover" class="contents">
                                        <x-ui.modals.popover alignment="top-full right-0 origin-top-right" width="w-64">
                                            <x-slot:trigger>
                                                <button type="button"
                                                        title="نمایش توضیحات"
                                                        class="inline-flex w-max items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:brightness-95 bg-[var(--md-sys-color-surface-container-highest)]">
                                                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-tertiary)]">comment</span>
                                                    <span>توضیحات</span>
                                                    <span class="material-symbols-rounded text-[12px] opacity-60 transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                                                </button>
                                            </x-slot:trigger>
                                            <x-slot:content>
                                                <div class="px-3 py-2 text-right text-[11px] leading-relaxed whitespace-pre-wrap text-[var(--md-sys-color-on-surface-variant)]">{{ $doc->revision }}</div>
                                            </x-slot:content>
                                        </x-ui.modals.popover>
                                    </div>
                                @else
                                    <span wire:key="dms-revision-empty" class="text-[11px] italic text-[var(--md-sys-color-outline)]">بدون توضیح</span>
                                @endif
                            </div>
                        </td>

                        <td data-col="action" class="relative whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                            <div class="absolute left-1.5 top-1.5 z-20">
                                <x-dashboard.reminder-trigger :for="$doc" variant="corner" tooltip-position="right"/>
                            </div>

                            <div class="flex flex-col items-center gap-1.5 pt-9">
                                <div class="flex items-center gap-1">
                                    @if ($doc->file)
                                        @if(!$isConfirmed)
                                            <x-ui.buttons.form wire:key="dms-row-confirm" variant="danger" icon="edit_document"
                                                               loading="confirmRead({{ $doc->id }})"
                                                               wire:click="confirmRead({{ $doc->id }})">
                                                تأیید دریافت
                                            </x-ui.buttons.form>
                                        @elseif ($isConfirmed && !$isRead)
                                            @if(str_ends_with(strtolower($doc->file), '.pdf'))
                                                <x-ui.buttons.form wire:key="dms-row-open" variant="tonal" icon="menu_book"
                                                                   data-url="{{ route('dms.file',$doc->file) }}"
                                                                   x-on:click="recordClick({ id: $el.closest('tr').dataset.docId, title: $el.closest('tr').dataset.docTitle, url: $el.dataset.url }); confirmAndSend({{ $doc->id }}, $el.dataset.url)">
                                                    مشاهده و تأیید
                                                </x-ui.buttons.form>
                                            @else
                                                <x-ui.buttons.form wire:key="dms-row-open" variant="tonal" icon="menu_book"
                                                                   href="{{ route('dms.file',$doc->file) }}"
                                                                   target="_blank"
                                                                   wire:loading.class="pointer-events-none" wire:target="incrementRead({{ $doc->id }})"
                                                                   wire:click="incrementRead({{ $doc->id }})"
                                                                   x-on:click="recordClick({ id: $el.closest('tr').dataset.docId, title: $el.closest('tr').dataset.docTitle, url: $el.href })">
                                                    مشاهده و تأیید
                                                </x-ui.buttons.form>
                                            @endif
                                        @else
                                            <x-ui.buttons.form wire:key="dms-row-reopen" variant="tonal" icon="visibility"
                                                               href="{{ route('dms.file',$doc->file) }}"
                                                               target="_blank"
                                                               wire:loading.class="pointer-events-none" wire:target="incrementRead({{ $doc->id }})"
                                                               wire:click="incrementRead({{ $doc->id }})"
                                                               x-on:click="recordClick({ id: $el.closest('tr').dataset.docId, title: $el.closest('tr').dataset.docTitle, url: $el.href })">
                                                مشاهده مجدد
                                            </x-ui.buttons.form>
                                        @endif
                                    @else
                                        <span wire:key="dms-row-nofile" class="inline-flex items-center gap-1 rounded-lg bg-[var(--md-sys-color-surface-container-highest)] px-2.5 py-1 text-xs text-[var(--md-sys-color-outline)]">
                                                <span class="material-symbols-rounded text-[14px]">link_off</span>
                                                فایل ندارد
                                            </span>
                                    @endif
                                </div>

                                @if($readCount > 0)
                                    <p wire:key="dms-readcount" class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">بازدید شما: {{ convertToPersian($readCount) }} بار</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr wire:key="dms-empty-row">
                        <td colspan="7" class="py-8">
                            @if($pendingFilter)
                                <div wire:key="dms-empty-pending" class="contents">
                                    <x-ui.empty icon="task_alt"
                                                title="هیچ سند معوقی باقی نمانده"
                                                description="فیلتر سندهای نیازمند اقدام فعال است"
                                                variant="filtered" />

                                    <div class="mt-3 flex justify-center">
                                        <x-ui.buttons.form variant="tonal" icon="filter_alt_off" wire:click="clearPendingFilter" loading="clearPendingFilter">
                                            نمایش همه اسناد
                                        </x-ui.buttons.form>
                                    </div>
                                </div>
                            @elseif($this->dateSpanActive())
                                <div wire:key="dms-empty-datespan" class="contents">
                                    <x-ui.empty icon="event_busy"
                                                title="سندی در این بازه تاریخ یافت نشد"
                                                description="فیلتر بازه تاریخ فعال است"
                                                variant="filtered" />

                                    <div class="mt-3 flex justify-center">
                                        <x-ui.buttons.form variant="tonal" icon="event_available" wire:click="clearDateSpan" loading="clearDateSpan">
                                            حذف فیلتر تاریخ
                                        </x-ui.buttons.form>
                                    </div>
                                </div>
                            @else
                                <div wire:key="dms-empty-none" class="contents">
                                    <x-ui.empty icon="folder_off"
                                                title="هیچ سندی یافت نشد"
                                                description="لطفاً فیلترها را بررسی کنید"
                                                variant="filtered" />
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforelse
    </x-ui.table>
</div>

@if($hasMorePages)
    <x-ui.buttons.load-more page wire:key="dms-load-more" action="loadMore" />
@endif

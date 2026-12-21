@use('App\Enums\ResourceType')
<div>
    <x-ui.modals.max-backdrop/>

    <div :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">
        <div class="mb-4 flex items-center gap-2">
            <div class="flex-1">
                <x-ui.forms.filters
                    placeholder="جستجو در رزروها..."
                    searchModel="gridSearch"
                    :declutterHide="true"
                    filterTitle="وضعیت رزرو"
                    activeCondition="this.$wire.get('historyShowAll') !== true"
                    clearAction="this.$wire.call('showAllHistory'); this.$wire.set('gridSearch', '')"
                >
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.buttons.form
                                variant="none"
                                icon="apps"
                                wire:click="showAllHistory"
                                class="h-10 px-4 gap-1.5 rounded-xl text-sm font-medium transition-colors"
                                x-bind:class="$wire.historyShowAll
                                    ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                                    : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)] bg-[var(--md-sys-color-surface-container-highest)]'"
                                x-bind:aria-pressed="$wire.historyShowAll"
                            >همه</x-ui.buttons.form>
                            @foreach($historyTabs as $tab)
                                <x-ui.buttons.form
                                    variant="none"
                                    :icon="$tab['icon']"
                                    wire:click="switchTab('{{ $tab['id'] }}')"
                                    class="h-10 px-4 gap-1.5 rounded-xl text-sm font-medium transition-colors"
                                    x-bind:class="(!$wire.historyShowAll && $wire.activeHistoryTab === '{{ $tab['id'] }}')
                                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)] bg-[var(--md-sys-color-surface-container-highest)]'"
                                    x-bind:aria-pressed="!$wire.historyShowAll && $wire.activeHistoryTab === '{{ $tab['id'] }}'"
                                >{{ $tab['label'] }}</x-ui.buttons.form>
                            @endforeach
                        </div>
                    </div>
                </x-ui.forms.filters>
            </div>
        </div>

        <div wire:key="reservation-grid-skeleton" wire:loading.block wire:target="gridSearch,switchTab,showAllHistory,sortBy,resetSort,applyDateSpan,clearDateSpan" class="hidden">
            <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="5" />
        </div>

        <x-ui.table
            wire:key="reservation-grid-table"
            wire:loading.remove
            wire:target="gridSearch,switchTab,showAllHistory,sortBy,resetSort,applyDateSpan,clearDateSpan"
            cardClass="relative min-h-[300px] overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm"
            tableClass="reservation-command-table min-w-full w-full border-separate border-spacing-0 text-sm"
        >
            <x-slot:head>
                <tr>
                    <th data-col="resource" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold">
                        <x-ui.table.sort-label column="resource" :sort="$gridSort" :sortDir="$gridSortDir">مورد رزرو</x-ui.table.sort-label>
                    </th>
                    <th data-col="time" class="hidden whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-start font-bold md:table-cell">
                        <x-ui.table.sort-label column="time" :sort="$gridSort" :sortDir="$gridSortDir">زمان</x-ui.table.sort-label>
                    </th>
                    <th data-col="status" class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">
                        <span>وضعیت</span>
                    </th>
                    <th class="whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-center font-bold">
                        @php($gridColumns = ['resource' => 'مورد رزرو', 'time' => 'زمان', 'status' => 'وضعیت'])
                        <x-ui.table.tools>
                            <x-ui.table.density-toggle/>
                            <x-ui.table.sort-popover :options="['time' => 'زمان', 'resource' => 'مورد رزرو']"
                                                     :sort="$gridSort" :sortDir="$gridSortDir" :isDefault="$gridSort === ''"/>
                            <x-ui.table.col-toggle :scope="'reservation'" :columns="$gridColumns"/>
                            <x-ui.forms.date-span-popover :active="$this->dateSpanActive()" :basisOptions="false"/>
                        </x-ui.table.tools>
                    </th>
                </tr>
            </x-slot:head>

            @forelse($this->gridReservations as $reservation)
                <tr wire:key="command-grid-row-{{ $reservation->id }}" data-rf="reservation-{{ $reservation->id }}" class="group relative isolate transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">

                    <td data-col="resource" class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle">
                        <div class="absolute inset-0 -z-10 pointer-events-none transition-colors duration-200"
                             :style="{ 'background-color': $store.tagged.tagBg(@js($reservation->id), @js('reservation')) }"></div>
                        <div class="flex items-center gap-3">
                            @if($reservation->resource->display_image_url)
                                <a href="{{ $reservation->resource->display_image_url }}" data-fancybox="history-{{ $reservation->id }}"
                                   data-caption="{{ $reservation->resource->name }}"
                                   aria-label="مشاهده تصویر {{ $reservation->resource->name }}" title="مشاهده تصویر"
                                   class="group/img relative w-10 h-10 shrink-0 overflow-hidden rounded-xl bg-[var(--md-sys-color-surface-container-high)] transition">
                                    <img src="{{ $reservation->resource->display_image_url }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                    <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover/img:opacity-100">
                                        <span class="material-symbols-rounded text-[18px] text-white">zoom_in</span>
                                    </span>
                                </a>
                            @else
                                <div class="w-10 h-10 rounded-xl bg-[var(--md-sys-color-surface-container-high)] flex items-center justify-center shrink-0">
                                    <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]">{{ $reservation->resource->icon }}</span>
                                </div>
                            @endif
                            <div class="flex flex-col min-w-0">
                                <span class="font-bold text-[13px] text-[var(--md-sys-color-on-surface)] truncate flex items-center gap-1">
                                    {{ $reservation->resource->name }}
                                    <span x-show="$store.pinned.isPinned({{ $reservation->id }}, 'reservation')" x-cloak class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-tertiary)] font-fill">push_pin</span>
                                </span>
                                <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ ResourceType::tryFrom($reservation->resource->type)?->getLabel() ?? $reservation->resource->type }}</span>
                                <span class="mt-0.5 text-[11px] font-bold text-[var(--md-sys-color-on-surface)] md:hidden">{{ $reservation->display_time }}</span>
                            </div>
                        </div>
                    </td>

                    <td data-col="time" class="hidden border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle md:table-cell text-[12px] text-[var(--md-sys-color-on-surface-variant)]">
                        {{ $reservation->display_time }}
                        @if(($reservation->series_count ?? 1) > 1)
                            <span wire:key="grid-series-count" class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] text-[10px] font-bold whitespace-nowrap ms-1">
                                <span class="material-symbols-rounded text-[12px]">repeat</span>{{ convertToPersian((string) $reservation->series_count) }}
                            </span>
                        @endif
                    </td>

                    <td data-col="status" class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 align-middle text-center">
                        @if($reservation->history_bucket === 'upcoming')
                            <span wire:key="grid-status-upcoming" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                                <span class="material-symbols-rounded text-[14px]">event_upcoming</span>پیش‌رو
                            </span>
                        @elseif($reservation->history_bucket === 'previous')
                            <span wire:key="grid-status-previous" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-[var(--md-sys-color-primary-container)]/30 text-[var(--md-sys-color-primary)]">
                                <span class="material-symbols-rounded text-[14px]">check</span>قبلی
                            </span>
                        @elseif($reservation->history_bucket === 'cancelled')
                            <span wire:key="grid-status-cancelled" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]">
                                <span class="material-symbols-rounded text-[14px]">block</span>{{ $reservation->status === 'cancelled_admin' ? 'لغو مدیریت' : 'لغو شخصی' }}
                            </span>
                            @if($reservation->cancel_reason || $reservation->cancelledBy)
                                <div wire:key="grid-cancel-reason" class="mt-1 text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] truncate max-w-[160px] mx-auto" title="{{ $reservation->cancelReasonLabel() }}">
                                    @if($reservation->cancelReasonLabel())
                                        {{ $reservation->cancelReasonLabel() }}@if($reservation->cancelledBy) · @endif
                                    @endif
                                    @if($reservation->cancelledBy)
                                        لغو توسط {{ $reservation->cancelledBy->name }}
                                    @endif
                                </div>
                            @endif
                        @elseif($reservation->history_bucket === 'released')
                            <span wire:key="grid-status-released" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]">
                                <span class="material-symbols-rounded text-[14px]">autorenew</span>آزادشده
                            </span>
                        @endif
                    </td>

                    <td class="relative border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-center align-middle">
                        <div class="reservation-action-cluster absolute left-2 top-0.5 z-20 flex items-center gap-1">
                            <div x-data="{ tagOpen: false }" class="relative shrink-0" x-on:click.away="tagOpen = false">
                                <button
                                    type="button"
                                    x-on:click.stop="tagOpen = !tagOpen"
                                    x-show="!$store.focus.hideTools"
                                    x-cloak
                                    :class="$store.tagged.isTagged(@js($reservation->id), @js('reservation')) ? '!opacity-100' : 'row-reveal'"
                                    class="w-6 h-6 p-0 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)] hover:text-[var(--md-sys-color-on-surface)] transition-all duration-200 active:scale-95 flex items-center justify-center"
                                    title="رنگ‌آمیزی رزرو"
                                    aria-label="رنگ‌آمیزی رزرو"
                                >
                                    <span
                                        class="material-symbols-rounded text-[14px] scale-75"
                                        :style="$store.tagged.isTagged(@js($reservation->id), @js('reservation')) ? { color: $store.tagged.solid($store.tagged.getTag(@js($reservation->id), @js('reservation'))) } : null"
                                    >palette</span>
                                </button>
                                <div
                                    x-show="tagOpen && !$store.focus.hideTools"
                                    x-cloak
                                    x-transition
                                    style="display: none;"
                                    class="absolute top-full mt-2 left-0 z-50 flex items-center gap-1 p-1 rounded-lg bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] shadow-lg"
                                >
                                    <template x-for="(col, i) in $store.tagged.palette" :key="i">
                                        <button
                                            type="button"
                                            x-on:click.stop="$store.tagged.setTag(@js($reservation->id), i, @js('reservation')); tagOpen = false"
                                            :aria-label="'رنگ ' + (i + 1)"
                                            class="w-5 h-5 rounded-lg border-2 transition-transform hover:scale-110"
                                            :class="$store.tagged.getTag(@js($reservation->id), @js('reservation')) === i ? 'border-[var(--md-sys-color-on-surface)]' : 'border-transparent'"
                                            :style="{ 'background-color': col }"
                                        ></button>
                                    </template>
                                    <button
                                        type="button"
                                        x-on:click.stop="$store.tagged.clearTag(@js($reservation->id), @js('reservation')); tagOpen = false"
                                        aria-label="برداشتن رنگ"
                                        title="برداشتن رنگ"
                                        class="w-5 h-5 rounded-lg flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-error)]"
                                    >
                                        <span class="material-symbols-rounded text-[14px]">close</span>
                                    </button>
                                </div>
                            </div>

                            <button
                                type="button"
                                x-show="!$store.focus.hideTools"
                                x-cloak
                                x-on:click.stop="$store.pinned.togglePin({{ $reservation->id }}, 'reservation'); $wire.set('gridPinned', $store.pinned.getPinned('reservation'))"
                                :class="$store.pinned.isPinned({{ $reservation->id }}, 'reservation') ? '!opacity-100 text-[var(--md-sys-color-tertiary)]' : 'row-reveal text-[var(--md-sys-color-on-surface-variant)]'"
                                class="w-6 h-6 p-0 rounded-lg hover:bg-[var(--md-sys-color-surface-container-high)] transition-all duration-200 active:scale-95 flex items-center justify-center"
                                title="سنجاق کردن رزرو"
                                aria-label="سنجاق کردن رزرو"
                            >
                                <span class="material-symbols-rounded text-[14px] scale-75" :class="{ 'font-fill': $store.pinned.isPinned({{ $reservation->id }}, 'reservation') }">push_pin</span>
                            </button>

                            <span @click.stop>
                                <x-dashboard.reminder-trigger :for="$reservation" variant="corner" tooltip-position="top"/>
                            </span>
                        </div>

                        <div class="inline-flex items-center gap-1">
                            <x-ui.buttons.form
                                variant="none"
                                size="sm-icon"
                                icon="visibility"
                                wire:click="viewInCanvas({{ $reservation->id }})"
                                class="text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                                title="مشاهده جزئیات"
                                aria-label="مشاهده جزئیات"
                            />

                            @if($reservation->history_bucket === 'upcoming' && $reservation->isCancellable())
                                <x-ui.buttons.form
                                    variant="none"
                                    size="sm-icon"
                                    icon="delete"
                                    loading="cancel"
                                    wire:key="grid-cancel-button"
                                    x-data=""
                                    x-on:click="{{ confirmDialog('cancel', $reservation->cancel_warning ? 'لغو رزروهای تکراری' : 'لغو رزرو', $reservation->cancel_warning ?? 'آیا از لغو این رزرو اطمینان دارید؟', $reservation->id, 'dispatch', 'danger') }}"
                                    class="text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)] transition-colors"
                                    title="لغو رزرو"
                                    aria-label="لغو رزرو"
                                />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr wire:key="reservation-history-empty">
                    <td colspan="4" class="py-8">
                        <x-ui.empty icon="{{ $historyShowAll ? 'inbox' : match($activeHistoryTab) { 'upcoming' => 'event_available', 'previous' => 'history_toggle_off', 'cancelled' => 'block', 'released' => 'autorenew', default => 'done_all' } }}" title="رزروی در این بخش نیست" variant="list" />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </div>

    @php($paging = $this->historyPaging(count($this->gridReservations)))
    @if($paging['more'])
        <x-ui.buttons.load-more page wire:key="grid-load-more" action="loadMoreGrid" />
    @elseif($paging['capped'])
        <p wire:key="reservation-grid-cap-hint" class="text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">برای دیدن رزروهای قدیمی‌تر، فیلتر یا جست‌وجو را محدودتر کنید</p>
    @endif
</div>

@use('App\Models\Ticket')
@php
    $sm = $presenter->statusMeta($selectedTicket['status']);
    $pm = $presenter->priorityMeta($selectedTicket['priority']);
    $fId = $presenter->formatId($selectedTicket);
    $createdRelative = $presenter->formatTimestamp($selectedTicket, 'created_at');
    $requesterName = $presenter->requesterLabel($selectedTicket);
    $deadlineChip = $presenter->deadlineChip($selectedTicket['completion_deadline'] ?? null, $selectedTicket['completion_date'] ?? null, $selectedTicket['status']);
@endphp

<div class="relative px-4 sm:px-6 py-2.5 max-sm:pt-6 sm:py-4 bg-gradient-to-l from-[var(--md-sys-color-primary)] to-[color-mix(in_srgb,var(--md-sys-color-primary)_85%,transparent)] text-[var(--md-sys-color-on-primary)] shrink-0 flex items-center justify-between gap-3">
    <div class="sm:hidden absolute inset-x-0 top-0 h-6 flex justify-center pt-1.5 touch-none cursor-grab"
         :class="max ? '!hidden' : ''"
         x-on:pointerdown="startDrag($event)"
         x-on:pointermove="moveDrag($event)"
         x-on:pointerup="endDrag()"
         x-on:pointercancel="endDrag()"
         data-ths-handle
         aria-label="کشیدن برای بستن">
        <span class="w-10 h-1 rounded-full bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_45%,transparent)]"></span>
    </div>

    <div class="flex items-center gap-3 sm:gap-4 flex-1 min-w-0">
        <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_15%,transparent)] flex items-center justify-center shrink-0">
            <span class="material-symbols-rounded text-lg sm:text-xl">confirmation_number</span>
        </span>
        <div class="flex flex-col flex-1 min-w-0">
            <h2 id="ths-modal-title" class="text-[15px] sm:text-base font-bold leading-tight truncate" title="{{ $selectedTicket['request_subject'] }}">{{ $selectedTicket['request_subject'] }}</h2>
            <div class="flex items-center gap-1.5 min-w-0 mt-0.5 text-[11px] sm:text-xs text-[color-mix(in_srgb,var(--md-sys-color-on-primary)_80%,transparent)]">
                <span dir="ltr" title="📆 {{ $createdRelative }}" class="cursor-help shrink-0 font-bold font-mono tracking-wide">{{ $fId }}</span>
                <x-ui.buttons.copy :text="$fId" message="شناسهٔ تیکت کپی شد." aria-label="کپی شناسه" class="!p-0 w-6 h-6 shrink-0 !text-[var(--md-sys-color-on-primary)] hover:!bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_15%,transparent)] hover:!text-[var(--md-sys-color-on-primary)] [&_span]:!text-[14px]"/>
                <span class="truncate">{{ $createdRelative }} · {{ $requesterName }}</span>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <x-ui.modals.maximize-button tone="on-primary" size="xs" class="hidden sm:inline-flex sm:h-9 sm:w-9"/>
        <x-ui.modals.close-button close="closeModal()" label="بستن پنجره" tone="on-primary" data-ths-close/>
    </div>
</div>

<div class="flex flex-col-reverse sm:flex-row sm:items-center gap-2 sm:gap-3 px-4 sm:px-6 py-2.5 bg-[var(--md-sys-color-surface)] shrink-0">
    <x-ui.buttons.tab-selector
        :activeTab="$modalTab"
        class="!mb-0 w-full sm:w-auto !shadow-none shrink-0"
        :buttonBaseClass="'relative flex-1 sm:flex-initial justify-center px-2 py-2 sm:px-5 sm:py-2 min-h-[44px] sm:min-h-0 rounded-xl text-xs sm:text-sm font-bold transition-all duration-300 z-10 flex items-center gap-1.5 sm:gap-2 shrink-0 whitespace-nowrap'"
        :buttonActiveClass="'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'"
        :tabs="[
            ['id' => 'request', 'label' => 'جزئیات', 'icon' => 'description'],
            ['id' => 'response', 'label' => 'پاسخ و پیگیری', 'icon' => 'forum', 'unread' => (int) ($selectedTicket['replies_count'] ?? 0)],
        ]"
    />

    <div class="flex items-center gap-1.5 min-w-0 overflow-x-auto scrollbar-hide sm:flex-1">
        @if($sm)
            <span wire:key="ths-modal-chip-status" class="shrink-0 inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $sm['bg'] }} {{ $sm['textColor'] }}">
                <span class="material-symbols-rounded text-[12px]">{{ $sm['icon'] }}</span>
                {{ $sm['title'] }}
            </span>
        @endif
        @if($pm)
            <span wire:key="ths-modal-chip-priority" class="shrink-0 inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $pm['bg'] }}">
                <span class="material-symbols-rounded text-[12px]">{{ $pm['icon'] }}</span>
                {{ $pm['title'] }}
            </span>
        @endif
        @if($deadlineChip)
            <span wire:key="ths-modal-chip-deadline" class="shrink-0 inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $deadlineChip['classes'] }}">
                <span class="material-symbols-rounded text-[12px]">{{ $deadlineChip['icon'] }}</span>
                {{ $deadlineChip['text'] }}
            </span>
        @endif
        <span wire:key="ths-modal-chip-reminder" class="shrink-0 ms-auto">
            <x-dashboard.reminder-trigger :for="(new Ticket)->forceFill(['id' => $selectedTicket['id']])" key-suffix="modal"/>
        </span>
    </div>
</div>

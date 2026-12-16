<div wire:key="{{ $kp }}-done-tools" class="flex shrink-0 items-center gap-0.5">
    <x-ui.hover-popover wire:key="{{ $kp }}-done-archive" alignment="top-full left-0 mt-2 origin-top-left" width="w-56" surface="tertiary">
        <x-slot:trigger>
            <span class="relative inline-flex">
                <button type="button" wire:click="toggleShowArchived" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                        @class([
                            $presenter->columnButtonBase(),
                            '!h-8 !w-8',
                            'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' => $showArchived,
                            $presenter->columnButtonIcon() => !$showArchived,
                        ])
                        title="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}" aria-label="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}">
                    <span class="material-symbols-rounded text-[18px]">{{ $showArchived ? 'unarchive' : 'archive' }}</span>
                </button>
                <span class="absolute -top-2 -left-2 inline-flex items-center justify-center rounded-lg bg-[var(--md-sys-color-tertiary)] px-2 py-0.5 text-[10px] font-bold whitespace-nowrap text-[var(--md-sys-color-on-tertiary)]">{{ convertToPersian($archivedCount > 99 ? '99+' : $archivedCount) }}</span>
            </span>
        </x-slot:trigger>
        <x-slot:body>
            <div class="p-3 text-[11.5px] leading-6">
                <p class="font-bold mb-1">{{ convertToPersian($archivedCount) }} وظیفهٔ آرشیو‌شده</p>
                <p>وظایف انجام‌شده و تأییدشده پس از مدتی بدون تغییر، شبانه آرشیو می‌شوند؛ چیزی حذف نمی‌شود. این دکمه آرشیو را باز می‌کند. برای برگرداندن هر کارت، «خروج از آرشیو» را بزنید.</p>
            </div>
        </x-slot:body>
    </x-ui.hover-popover>

    @if(!$showArchived)
        <button type="button" wire:key="{{ $kp }}-done-history" wire:click="toggleShowAllDone" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                @class([
                    $presenter->columnButtonBase(),
                            '!h-8 !w-8',
                    'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $showAllDone,
                    $presenter->columnButtonIcon() => !$showAllDone,
                ])
                title="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش همهٔ موارد قدیمی‌تر' }}" aria-label="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش تمام موارد قدیمی‌تر' }}">
            <span class="material-symbols-rounded text-[18px]">{{ ($showAllDone || $search !== '') ? 'history_toggle_off' : 'history' }}</span>
        </button>
    @endif
</div>

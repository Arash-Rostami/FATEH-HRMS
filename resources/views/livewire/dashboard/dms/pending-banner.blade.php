<div wire:loading.delay wire:target="togglePendingFilter,clearPendingFilter,confirmRead,incrementRead,sortBy,resetSort,switchTab,search,activeFilter,toggleFilter,applyDateSpan,clearDateSpan,setDateBasis"
     class="absolute inset-0 z-50 flex items-center justify-center rounded-2xl bg-[var(--md-sys-color-surface)]/55 backdrop-blur-[1px]">
    <x-ui.loaders.spin-badge text="در حال به‌روزرسانی..."/>
</div>

@if($this->receivePendingCount > 0 || $this->readPendingCount > 0)
    <div wire:key="dms-pending-banner" class="relative z-20 flex gap-3 rounded-2xl bg-[var(--md-sys-color-error)]/10 p-4 shadow-sm animate-fade-in-up">
        <div class="mt-0.5 shrink-0">
            <span class="material-symbols-rounded text-2xl text-[var(--md-sys-color-error)]">error</span>
        </div>

        <div class="min-w-0 flex-1 text-sm leading-7 text-justify text-[var(--md-sys-color-on-error-container)]">
            <p class="mb-1.5 font-bold">اقدام مورد نیاز</p>
            <p>
                در کارتابل شما،
                @if($this->receivePendingCount > 0)
                    <span wire:key="dms-pending-receive" class="contents">
                        <button type="button"
                                wire:loading.attr="disabled" wire:target="togglePendingFilter('receive')"
                                wire:click="togglePendingFilter('receive')"
                                class="whitespace-nowrap rounded-lg px-2 py-0.5 text-[10px] font-bold transition-colors {{ $pendingFilter === 'receive' ? 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]' : 'bg-[var(--md-sys-color-surface-container-highest)] hover:text-[var(--md-sys-color-error)]' }}"
                        >{{ convertToPersian($this->receivePendingCount) }}</button>
                        سند به تأیید دریافت
                    </span>
                @endif
                @if($this->receivePendingCount > 0 && $this->readPendingCount > 0)
                    <span wire:key="dms-pending-and">و</span>
                @endif
                @if($this->readPendingCount > 0)
                    <span wire:key="dms-pending-read" class="contents">
                        <button type="button"
                                wire:loading.attr="disabled" wire:target="togglePendingFilter('read')"
                                wire:click="togglePendingFilter('read')"
                                class="whitespace-nowrap rounded-lg px-2 py-0.5 text-[10px] font-bold transition-colors {{ $pendingFilter === 'read' ? 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]' : 'bg-[var(--md-sys-color-surface-container-highest)] hover:text-[var(--md-sys-color-error)]' }}"
                        >{{ convertToPersian($this->readPendingCount) }}</button>
                        سند به تأیید مطالعه
                    </span>
                @endif
                دارند؛ لطفاً اقدام بفرمایید. این اقدام به عنوان امضای دیجیتال، تأیید آگاهی شما از اطلاعات ارائه شده تلقی می‌شود.
            </p>
            @if($pendingFilter)
                <x-ui.buttons.form variant="tonal" icon="filter_alt_off" wire:key="dms-pending-clear"
                                   wire:click="clearPendingFilter" loading="clearPendingFilter" class="mt-2">
                    نمایش همه اسناد
                </x-ui.buttons.form>
            @endif
        </div>
    </div>
@endif

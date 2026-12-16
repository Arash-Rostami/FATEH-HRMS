<div x-data="{ busy: 0 }" x-on:attach-busy.window="busy = Math.max(0, busy + ($event.detail.busy ? 1 : -1))" x-bind:inert="busy > 0" class="flex flex-col gap-2.5">
    <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">کارهایی که می‌توانید انجام دهید</p>

    <div class="flex flex-wrap items-end gap-2">
    <div class="contents">
    @if($this->canAssign)
        @php $selectedAssignee = $this->assignableUsers->firstWhere('id', (int) $assigneeId); @endphp
        <div wire:key="ths-workspace-assign" class="flex items-center gap-2 flex-wrap max-sm:w-full">
            <div x-data="{ open: false }" data-ths-picker class="relative max-sm:flex-1 min-w-0">
                <button type="button"
                        x-on:click="open = !open"
                        x-on:click.outside="open = false"
                        aria-haspopup="listbox"
                        :aria-expanded="open"
                        class="w-full sm:w-auto flex items-center gap-2 text-xs rounded-xl ps-2 pe-3 h-10 text-[var(--md-sys-color-on-surface)] focus:outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)] sm:min-w-[180px] bg-[var(--md-sys-color-surface-container-highest)]">
                    @if($selectedAssignee)
                        <div wire:key="ths-assignee-selected" class="flex-shrink-0">
                            <x-dashboard.user-avatar :user="$selectedAssignee" size="xs"/>
                        </div>
                    @else
                        <span wire:key="ths-assignee-placeholder" class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-surface-variant)]">person_search</span>
                    @endif
                    <span class="truncate">{{ $selectedAssignee?->name ?? 'چه کسی رسیدگی کند؟' }}</span>
                    @if($selectedAssignee)<x-ui.presence-tag wire:key="ths-assignee-tag" :status="$selectedAssignee->presence"/>@endif
                    <span class="material-symbols-rounded text-[16px] ms-auto text-[var(--md-sys-color-on-surface-variant)]">expand_more</span>
                </button>

                <div x-show="open" x-transition style="display: none;" role="listbox"
                     class="absolute z-50 mt-1 w-60 max-w-full bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)] rounded-xl shadow-lg overflow-hidden">
                    <ul class="max-h-56 overflow-y-auto custom-scrollbar">
                        @foreach($this->assignableUsers as $candidate)
                            <li wire:key="ths-assignee-{{ $candidate->id }}">
                                <button type="button"
                                        wire:click="$set('assigneeId', '{{ $candidate->id }}')"
                                        x-on:click="open = false"
                                        role="option"
                                        aria-selected="{{ $candidate->id === (int) $assigneeId ? 'true' : 'false' }}"
                                        class="w-full flex items-center gap-2 text-start px-3 py-2 min-h-[44px] text-xs hover:bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface)] transition-colors {{ $candidate->id === (int) $assigneeId ? 'bg-[var(--md-sys-color-primary-container)]/50 font-bold' : '' }}">
                                    <div class="flex-shrink-0">
                                        <x-dashboard.user-avatar :user="$candidate" size="sm"/>
                                    </div>
                                    <span class="truncate">{{ $candidate->name }}</span>
                                    <x-ui.presence-tag :status="$candidate->presence" class="ms-auto"/>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <x-ui.buttons.form type="button" wire:click="assign" loading="assign" icon="person_add"
                    x-bind:disabled="!$wire.assigneeId"
                    class="max-sm:min-h-[44px]">
                تعیین مسئول
            </x-ui.buttons.form>
        </div>
    @endif

        <div class="flex items-center gap-2 ms-auto order-last">
            @if($this->embedded)
                <div wire:key="ths-action-reminder" class="contents">
                    <x-dashboard.reminder-trigger :for="$this->ticket"/>
                </div>
            @endif
            @if($this->canWithdraw)
                <x-ui.buttons.form wire:key="ths-withdraw-ticket" type="button" loading="withdrawTicket" variant="none" icon="close"
                        x-on:click="{{ confirmDialog('withdrawTicket', 'لغو درخواست', 'درخواست شما برای همیشه بسته می‌شود و دیگر نمی‌توانید در آن پیام بدهید. درخواست را لغو می‌کنید؟', null, 'dispatch', 'danger') }}"
                        class="h-10 max-sm:min-h-[44px] px-4 gap-2 rounded-xl text-sm font-bold text-[var(--md-sys-color-on-error-container)] bg-[var(--md-sys-color-error-container)] not-disabled:hover:brightness-95 transition-all duration-200 active:scale-95 disabled:opacity-50">
                    لغو درخواست
                </x-ui.buttons.form>
            @endif
        </div>
    </div>

    @if($this->canReroute || $this->canRelease)
        <div wire:key="ths-workspace-actions" class="contents">
            @if($this->canReroute)
                <div wire:key="ths-workspace-reroute" class="flex items-end gap-2 flex-wrap max-sm:w-full">
                    <div class="w-56 max-sm:flex-1 max-sm:min-w-0">
                        <x-ui.forms.select label="کدام واحد؟" name="rerouteTo" wire:model="rerouteTo" icon="domain">
                            <option value="">انتخاب واحد...</option>
                            @foreach($this->departmentOptions as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>
                    <x-ui.buttons.form type="button" loading="rerouteTicket" variant="tonal" icon="alt_route"
                            x-on:click="{{ confirmDialog('rerouteTicket', 'ارجاع به واحد دیگر', 'تیکت به واحد انتخاب‌شده فرستاده و بدون مسئول می‌شود. ادامه می‌دهید؟') }}"
                            x-bind:disabled="!$wire.rerouteTo || !$wire.replyForm.body.trim()"
                            class="max-sm:min-h-[44px]">
                        ارجاع به واحد دیگر
                    </x-ui.buttons.form>
                </div>
            @endif

            @if($this->canRelease)
                <x-ui.buttons.form wire:key="ths-release-ticket" type="button" loading="releaseTicket" variant="tonal" icon="undo"
                        x-on:click="{{ confirmDialog('releaseTicket', 'بازگشت به صف', 'تیکت به صف همین واحد برمی‌گردد تا دوباره برای آن مسئول تعیین شود. ادامه می‌دهید؟') }}"
                        x-bind:disabled="!$wire.replyForm.body.trim()"
                        class="max-sm:min-h-[44px]">
                    بازگشت به صف
                </x-ui.buttons.form>
            @endif
        </div>
    @endif
    </div>

    @if($this->canReroute || $this->canRelease)
        <p wire:key="ths-workspace-actions-hint" class="w-full flex items-center gap-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[14px]">info</span>
            دلیل را در کادر پاسخ بنویسید و مستقیم «ارجاع به واحد دیگر» یا «بازگشت به صف» را بزنید. درخواست‌دهنده هم دلیل را می‌بیند.
        </p>
    @endif
</div>

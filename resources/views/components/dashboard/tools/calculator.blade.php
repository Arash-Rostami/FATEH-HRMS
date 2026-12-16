<div x-data="calculator()" x-ref="calculatorModal" dir="rtl" x-cloak>
    <x-ui.modals.backdrop label="ماشین‌حساب" x-show="open" x-layer.mobile="open" x-layer-close="minimize()" :minimizable="true">
        <x-slot:icon>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)]">
                <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-primary-container)]">calculate</span>
            </div>
        </x-slot:icon>

        <x-slot:heading>
            <p class="text-sm font-semibold leading-none" style="color:var(--md-sys-color-on-primary);">ماشین‌حساب</p>
            <p class="mt-1 text-xs leading-none" style="color:rgba(255,255,255,.70);">محاسبه و مرور نتیجه‌ها</p>
        </x-slot:heading>

        <div class="px-5 pt-5">
            <div class="flex flex-col rounded-xl overflow-hidden bg-[var(--md-sys-color-surface-container-highest)]">

                <div x-show="history.length > 0">
                    <div class="flex items-center justify-between px-4 pt-2 pb-1">
                        <span class="text-[10px]" style="color:var(--md-sys-color-outline);">محاسبات اخیر</span>
                        <div class="flex items-center gap-2">
                            <x-ui.buttons.form variant="ghost" size="sm" icon="content_copy" x-on:click="copyLedger()">کپی محاسبات</x-ui.buttons.form>
                            <x-ui.buttons.form variant="ghost" size="sm" class="!text-[var(--md-sys-color-error)]" x-on:click="history = []; saveState()">پاک کردن محاسبات</x-ui.buttons.form>
                        </div>
                    </div>
                    <div class="px-4 pb-2 flex flex-col-reverse gap-1 overflow-y-auto"
                         style="max-height: 120px; scrollbar-width: none;">
                        <template x-for="(item, index) in history" :key="index">
                            <div
                                class="flex justify-between items-center text-xs opacity-70 hover:opacity-100 transition-opacity">
                                <span x-text="item.eq" dir="ltr" class="font-mono text-[10px]"
                                      style="color:var(--md-sys-color-outline);"></span>
                                <button @click="useHistory(item.res)"
                                        class="font-mono font-bold cursor-pointer transition-colors"
                                        style="color:var(--md-sys-color-primary);"
                                        x-text="item.res" dir="ltr"></button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="px-4 pb-3 pt-1 flex items-center gap-2"
                     :class="history.length > 0 ? 'bg-[var(--md-sys-color-surface-variant)]/50' : ''">
                    <input type="text" x-bind:value="display === 'Error!' ? 'محاسبه انجام نشد' : formattedDisplay" aria-label="نتیجهٔ محاسبه" x-ref="display" @click="copyToClipboard()" readonly
                           class="bg-transparent text-2xl font-mono text-right outline-none w-full cursor-pointer"
                           style="color:var(--md-sys-color-on-surface);font-feature-settings:'tnum';" dir="ltr">
                    <x-ui.buttons.form variant="ghost" size="sm-icon" icon="backspace" x-on:click="backspace()" x-show="display"
                                       title="حذف آخرین کاراکتر" aria-label="حذف آخرین کاراکتر"/>
                </div>
            </div>
        </div>

        <div class="p-5 pt-4">
            @php
                $buttons = [
                    ['l'=>'7','a'=>"appendToDisplay('7')"],['l'=>'8','a'=>"appendToDisplay('8')"],['l'=>'9','a'=>"appendToDisplay('9')"],['l'=>'÷','a'=>"appendToDisplay('/')"],
                    ['l'=>'4','a'=>"appendToDisplay('4')"],['l'=>'5','a'=>"appendToDisplay('5')"],['l'=>'6','a'=>"appendToDisplay('6')"],['l'=>'×','a'=>"appendToDisplay('*')"],
                    ['l'=>'1','a'=>"appendToDisplay('1')"],['l'=>'2','a'=>"appendToDisplay('2')"],['l'=>'3','a'=>"appendToDisplay('3')"],['l'=>'+','a'=>"appendToDisplay('+')"],
                    ['l'=>'C','a'=>'clearDisplay()'],['l'=>'.','a'=>"appendToDisplay('.')"],['l'=>'0','a'=>"appendToDisplay('0')"],['l'=>'−','a'=>"appendToDisplay('-')"],
                ];
            @endphp

            <div class="grid grid-cols-4 gap-2" data-calc-keypad>
                @foreach($buttons as $btn)
                    @php
                        $isOp    = in_array($btn['l'], ['÷','×','+','−']);
                        $isClear = $btn['l'] === 'C';
                        $style   = $isOp
                            ? 'background:var(--md-sys-color-tertiary-container);color:var(--md-sys-color-on-tertiary-container);'
                            : ($isClear
                                ? 'background:color-mix(in srgb,var(--md-sys-color-error) 12%,transparent);color:var(--md-sys-color-error);'
                                : 'background:var(--md-sys-color-surface-container-highest);color:var(--md-sys-color-on-surface);');
                    @endphp
                    <button @click="{{ $btn['a'] }}"
                            class="flex items-center justify-center rounded-xl text-sm font-semibold transition-all duration-150 hover:-translate-y-px active:scale-95"
                            style="height:48px;{{ $style }}">{{ $btn['l'] }}</button>
                @endforeach

                <x-ui.buttons.form x-on:click="calculate()" class="col-span-4 !h-[52px] !w-full text-base font-bold" title="محاسبه" aria-label="محاسبه">
                    =
                </x-ui.buttons.form>
            </div>
        </div>
    </x-ui.modals.backdrop>

    {{-- ── Minimized dock pill ─────────────────────────────────────────── --}}
    <template x-teleport="#tool-dock">
        <x-dashboard.navbars.dock
            show="minimized"
            on-click="restore()"
            label="ماشین‌حساب"
            value-expr="history.length ? history[0].res : (display === 'Error!' ? 'محاسبه انجام نشد' : (display ? formattedDisplay : 'آماده'))"
            restore-fn="restore()"
            close-fn="closeModal()">

            <x-slot:icon>
                <div class="flex h-6 w-6 items-center justify-center rounded-lg bg-[var(--md-sys-color-surface-container-highest)]">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-surface-variant)]">calculate</span>
                </div>
            </x-slot:icon>

        </x-dashboard.navbars.dock>
    </template>
</div>

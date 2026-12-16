<div x-data="stopwatch('{{ asset('build/assets/audio/alarm.mp3') }}')"
     x-ref="stopwatchModal"
     dir="rtl" x-cloak>

    <x-ui.modals.backdrop label="زمان‌سنج" x-show="open" x-layer.mobile="open" x-layer-close="minimize()" :minimizable="true">

        <x-slot:icon>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)]">
                <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-primary-container)]">timer</span>
            </div>
        </x-slot:icon>

        <x-slot:heading>
            <p class="text-sm font-semibold leading-none" style="color:var(--md-sys-color-on-primary);"
               x-text="reminderTitle ? 'یادآوری: ' + reminderTitle : 'زمان‌سنج'"></p>
            <p class="mt-1 text-xs leading-none" style="color:rgba(255,255,255,.70);"
               x-text="timer.running ? 'در حال شمارش' : 'متوقف'"></p>
        </x-slot:heading>

        <div x-show="missedNotice || soundBlocked" x-cloak role="status"
             class="mx-5 mt-5 rounded-lg px-4 py-2 text-center text-xs text-[var(--md-sys-color-on-surface-variant)] bg-[var(--md-sys-color-surface-container-highest)]"
             x-text="soundBlocked ? 'زمان تمام شد؛ مرورگر اجازهٔ پخش زنگ نداد' : 'زمان تعیین‌شده گذشته است'"></div>

        {{-- Ring --}}
        <div class="flex flex-col items-center px-5 pt-6 pb-2">
            <div class="relative w-36 h-36 flex items-center justify-center">
                <svg class="absolute inset-0 w-full h-full -rotate-90" viewBox="0 0 144 144">
                    <circle cx="72" cy="72" r="62" fill="none" stroke="currentColor"
                            class="text-white/10" stroke-width="8"/>
                    <circle cx="72" cy="72" r="62" fill="none"
                            stroke="var(--md-sys-color-primary-container)"
                            stroke-width="8" stroke-linecap="round"
                            :stroke-dasharray="`${Math.min(1, timer.seconds / (armedTotal || 300)) * 389.56} 389.56`"
                            style="transition:stroke-dasharray 1s linear;"/>
                </svg>
                <div class="text-center z-10">
                    <div role="timer" aria-label="زمان باقی‌مانده" class="text-3xl font-bold text-[var(--md-sys-color-on-surface)] [font-feature-settings:'tnum']">
                        <span dir="ltr" x-text="displaySeconds(timer.seconds)"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Controls --}}
        <div class="flex items-center justify-center gap-4 px-5 py-4">
            <x-ui.buttons.form variant="tonal" size="icon" icon="restart_alt" x-on:click="resetTimer()"
                               title="بازنشانی به ۵ دقیقه" aria-label="بازنشانی به ۵ دقیقه"/>

            <x-ui.buttons.form x-on:click="toggleTimer()" class="!h-16 !w-16 !p-0"
                               x-bind:title="timer.running ? 'توقف' : 'شروع'"
                               x-bind:aria-label="timer.running ? 'توقف' : 'شروع'">
                <span class="material-symbols-rounded text-[32px]"
                      x-text="timer.running ? 'pause' : 'play_arrow'"></span>
            </x-ui.buttons.form>

            <x-ui.buttons.form variant="danger" size="icon" icon="alarm_off" x-on:click="stopAlarm()" x-show="alarmInterval"
                               title="قطع زنگ" aria-label="قطع زنگ"/>
            <x-ui.buttons.form variant="tonal" size="icon" icon="snooze" x-on:click="snooze(5)" x-show="alarmInterval"
                               title="زنگ را ۵ دقیقه عقب بیندازید" aria-label="زنگ را ۵ دقیقه عقب بیندازید"/>
            <div x-show="!alarmInterval" class="w-10 h-10"></div>
        </div>

        {{-- Presets --}}
        <div class="px-5 pb-2">
            <p class="text-[11px] font-semibold uppercase tracking-widest mb-3 text-center text-[var(--md-sys-color-outline)]">زمان‌های آماده</p>
            <div class="flex flex-wrap justify-center gap-2">
                @foreach([[300,'۵'],[600,'۱۰'],[900,'۱۵'],[1800,'۳۰'],[3600,'۶۰']] as [$secs,$label])
                    <x-ui.buttons.form variant="tonal" size="sm" x-on:click="setTimerPreset({{ $secs }})">
                        {{ $label }} دقیقه
                    </x-ui.buttons.form>
                @endforeach
            </div>
        </div>

        {{-- Custom input --}}
        <div class="px-5 pb-6 pt-3">
            <input type="number" min="1" max="1440" step="1"
                   x-model.number="customMins"
                   @dblclick="setCustomMinutes()"
                   @blur="setCustomMinutes()"
                   @keydown.enter.prevent="setCustomMinutes()"
                   placeholder="زمان دلخواه (دقیقه)"
                   class="w-full rounded-xl px-4 py-3 text-sm text-center outline-none transition-all duration-150 bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface)] focus:ring-2 focus:ring-[var(--md-sys-color-primary)]">
        </div>

    </x-ui.modals.backdrop>

    {{-- ── Minimized dock pill ─────────────────────────────────────────── --}}
    <template x-teleport="#tool-dock">
        <x-dashboard.navbars.dock
            show="minimized"
            on-click="restore()"
            label-expr="reminderTitle ? 'یادآوری: ' + reminderTitle : (timer.running ? 'در حال شمارش' : 'متوقف')"
            value-expr="displaySeconds(timer.seconds)"
            alarm="alarmInterval"
            restore-fn="restore()"
            close-fn="closeModal()">

            <x-slot:icon>
                <div class="flex h-6 w-6 items-center justify-center rounded-lg bg-[var(--md-sys-color-surface-container-highest)]">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-surface-variant)]"
                          x-text="alarmInterval ? 'notifications_active' : 'timer'"></span>
                </div>
            </x-slot:icon>

            <x-slot:controls>
                <x-ui.buttons.form variant="ghost" size="sm-icon" x-on:click.stop="toggleTimer()"
                                   title="شروع یا توقف زمان‌سنج" aria-label="شروع یا توقف زمان‌سنج">
                    <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]"
                          x-text="timer.running ? 'pause' : 'play_arrow'"></span>
                </x-ui.buttons.form>
            </x-slot:controls>

            <x-slot:alarmText>
                <span class="text-[12px] font-bold text-red-700 dark:text-red-300 animate-bounce">زمان تمام شد</span>
            </x-slot:alarmText>

            <x-slot:alarmControls>
                <button @click.stop="snooze(5)"
                        class="flex items-center justify-center rounded-lg px-2 py-1 bg-white/20 text-white hover:bg-white/30 transition-colors text-[11px] font-bold">
                    ۵ دقیقه بعد
                </button>
                <button @click.stop="stopAlarm(); restore()"
                        class="flex items-center justify-center rounded-lg px-3 py-1 bg-red-700 text-white dark:bg-red-400 dark:text-red-950 hover:bg-red-800 dark:hover:bg-red-300 transition-colors text-[11px] font-bold">
                    قطع زنگ
                </button>
            </x-slot:alarmControls>

        </x-dashboard.navbars.dock>
    </template>
</div>

@props(['id' => 'jazz-radio'])

<div x-data="radio('{{ $id }}')" dir="rtl" x-cloak>

    <x-ui.modals.backdrop label="رادیو" x-show="open" x-layer.mobile="open" x-layer-close="minimize()" :minimizable="true">

        <x-slot:icon>
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)]">
                <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-primary-container)]">radio</span>
            </div>
        </x-slot:icon>

        <x-slot:heading>
            <div class="flex flex-col justify-center">
                <h3 class="truncate text-sm font-bold tracking-tight text-[var(--md-sys-color-on-primary)]"
                    x-text="`رادیو ${currentGenreLabel}`"></h3>
                <p class="text-[11px] font-medium text-[rgba(255,255,255,0.7)]" x-text="status"></p>
            </div>
        </x-slot:heading>

        <div class="flex flex-col gap-5 px-5 py-6">

            {{-- Digital Receiver Display --}}
            <div class="relative flex min-h-[64px] items-center gap-4 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-surface)]">
                    <div x-show="playing && volume > 0" class="flex h-4 items-end gap-[2px]">
                        <template x-for="(d,i) in [0,90,180,270,360]" :key="i">
                            <span class="block w-[2px] animate-eq rounded-sm bg-[var(--md-sys-color-primary)]"
                                  :style="`animation-delay: ${d}ms; height: ${[6,14,9,14,6][i]}px`"
                                  style="transform-origin: bottom;"></span>
                        </template>
                    </div>
                    <span x-show="!(playing && volume > 0)" class="h-2.5 w-2.5 rounded-full"
                          :style="playing ? 'background:var(--presence-onsite)' : (status==='پخش انجام نشد'||status==='هیچ ایستگاهی آمادهٔ پخش نیست' ? 'background:var(--md-sys-color-error)' : 'background:var(--md-sys-color-outline)')"></span>
                </div>

                <div class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate text-sm font-bold text-[var(--md-sys-color-on-surface)]"
                          x-text="currentStationUrl ? currentStationName : 'یک ایستگاه انتخاب کنید'"></span>
                    <span class="truncate text-[11px] font-medium text-[var(--md-sys-color-outline)]"
                          x-text="currentStationUrl ? currentGenreLabel : status"></span>
                </div>

                <div x-show="isLoading" class="flex shrink-0 items-center justify-center">
                    <span class="material-symbols-rounded animate-spin text-[20px] text-[var(--md-sys-color-primary)]">progress_activity</span>
                </div>
            </div>

            {{-- Tabs (x-ui.buttons.tab-selector grammar; Alpine-driven, so not the shared Livewire component itself) --}}
            <div class="flex w-full rounded-2xl bg-[var(--md-sys-color-surface-variant)]/40 p-1">
                <button type="button" @click="tab = 'stations'"
                        :class="tab === 'stations'
                            ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                            : 'text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                        class="flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-3 py-2 text-xs font-bold transition-all duration-300">
                    <span class="material-symbols-rounded text-base">library_music</span>
                    ایستگاه‌ها
                </button>
                <button type="button" @click="tab = 'play'"
                        :class="tab === 'play'
                            ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                            : 'text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                        class="flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-3 py-2 text-xs font-bold transition-all duration-300">
                    <span class="material-symbols-rounded text-base">smart_display</span>
                    پخش
                </button>
            </div>

            <div class="relative min-h-[160px]">
                {{-- Tab: Play --}}
                <div x-show="tab === 'play'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="absolute inset-0 flex items-center justify-between gap-4 px-2">

                    {{-- Volume Fader --}}
                    <div class="flex flex-col items-center gap-3">
                        <x-ui.buttons.form variant="ghost" size="sm-icon" x-on:click="toggleMute()"
                                           x-bind:title="volume == 0 ? 'روشن کردن صدا' : 'بی‌صدا کردن'"
                                           x-bind:aria-label="volume == 0 ? 'روشن کردن صدا' : 'بی‌صدا کردن'">
                            <span class="material-symbols-rounded text-[18px]"
                                  x-text="volume == 0 ? 'volume_off' : (volume < 0.5 ? 'volume_down' : 'volume_up')"></span>
                        </x-ui.buttons.form>

                        <div x-ref="volTrack" role="slider" tabindex="0" aria-label="بلندی صدا"
                             :aria-valuenow="Math.round(volume * 100)" aria-valuemin="0" aria-valuemax="100"
                             @keydown.arrow-up.prevent="setVolume(volume + 0.05)"
                             @keydown.arrow-down.prevent="setVolume(volume - 0.05)"
                             @pointerdown="volDragging = true; $event.currentTarget.setPointerCapture?.($event.pointerId); setVolumeFromY($event)"
                             @pointermove="volDragging && setVolumeFromY($event)"
                             @pointerup="volDragging = false"
                             @pointercancel="volDragging = false"
                             class="relative h-20 w-8 cursor-pointer touch-none rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">
                            <div class="absolute inset-1 overflow-hidden rounded-lg bg-[var(--md-sys-color-surface)]">
                                <div class="absolute inset-x-0 bottom-0 w-full rounded-lg bg-[var(--md-sys-color-primary)]"
                                     :class="volDragging ? 'transition-none' : 'transition-[height] duration-150 ease-out'"
                                     :style="`height: ${volume * 100}%`">
                                    <div class="absolute inset-x-1 top-1 h-1 rounded-sm bg-white/40"></div>
                                </div>
                            </div>
                        </div>

                        <span class="text-[10px] font-bold text-[var(--md-sys-color-outline)]" x-text="faPercent + '٪'"></span>
                    </div>

                    {{-- Main Deck Controls --}}
                    <div class="flex flex-1 items-center justify-center gap-4">
                        <x-ui.buttons.form variant="tonal" size="icon" icon="skip_next" x-on:click="nextStation()"
                                           title="ایستگاه بعد" aria-label="ایستگاه بعد"/>

                        <x-ui.buttons.form x-on:click="togglePlay()" class="!h-20 !w-20 !p-0"
                                           x-bind:title="playing ? 'توقف' : 'پخش'"
                                           x-bind:aria-label="playing ? 'توقف' : 'پخش'">
                            <span class="material-symbols-rounded text-[36px]" x-text="playing ? 'pause' : 'play_arrow'"></span>
                        </x-ui.buttons.form>

                        <x-ui.buttons.form variant="tonal" size="icon" icon="skip_previous" x-on:click="prevStation()"
                                           title="ایستگاه قبل" aria-label="ایستگاه قبل"/>

                        <x-ui.buttons.form variant="tonal" size="icon" icon="refresh" x-on:click="fetchStations(true)"
                                           x-bind:class="isLoading ? '[&_.material-symbols-rounded]:animate-spin' : ''"
                                           title="بارگذاری دوباره ایستگاه‌ها" aria-label="بارگذاری دوباره ایستگاه‌ها"/>
                    </div>
                </div>

                {{-- Tab: Stations --}}
                <div x-show="tab === 'stations'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="absolute inset-0 flex flex-col justify-center gap-5">

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-[var(--md-sys-color-outline)]">سبک موسیقی</label>
                        </div>
                        <div class="flex snap-x overflow-x-auto pb-2 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                            <div class="flex gap-2">
                                <template x-for="g in genres" :key="g.value">
                                    <button @click="currentGenre = g.value"
                                            class="shrink-0 snap-start rounded-xl px-4 py-2 text-xs font-bold transition-colors duration-200 active:scale-95"
                                            :class="currentGenre === g.value
                                                ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                                                : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]'"
                                            x-text="g.label"></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-[10px] font-bold uppercase tracking-wider text-[var(--md-sys-color-outline)]">ایستگاه‌های در دسترس</label>
                        <div class="relative">
                            <select dir="ltr" x-model="currentStationUrl"
                                    class="w-full appearance-none rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3.5 pl-12 text-sm font-medium text-[var(--md-sys-color-on-surface)] outline-none transition-all focus:ring-2 focus:ring-[var(--md-sys-color-primary)]">
                                <template x-for="station in stations" :key="station.stationuuid">
                                    <option :value="station.url_resolved" x-text="station.name"></option>
                                </template>
                            </select>
                            <span class="material-symbols-rounded pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[20px] text-[var(--md-sys-color-outline)]">music_note</span>
                        </div>
                        <p class="mt-2 text-start text-[10px] font-medium text-[var(--md-sys-color-outline)]"
                           x-text="stations.length ? faDigits(stations.length) + ' ایستگاه پیدا شد' : ''"></p>
                    </div>
                </div>
            </div>
        </div>

    </x-ui.modals.backdrop>

    <template x-teleport="#tool-dock">
        <x-dashboard.navbars.dock
            show="minimized"
            on-click="restore()"
            label="رادیو"
            value-expr="currentStationName || 'آماده'"
            restore-fn="restore()"
            close-fn="closeModal()">

            <x-slot:icon>
                <div class="flex h-6 w-6 items-center justify-center rounded-lg bg-[var(--md-sys-color-surface-container-highest)]">
                    <div x-show="playing && volume > 0" class="flex h-3 items-end gap-[2px]">
                        <template x-for="(d,i) in [0,100,200,150,50]" :key="i">
                            <span class="block w-[1.5px] animate-eq rounded-sm bg-[var(--md-sys-color-primary)]"
                                  :style="`animation-delay: ${d}ms; height: ${[5,10,7,10,5][i]}px`"
                                  style="transform-origin:bottom;"></span>
                        </template>
                    </div>
                    <span x-show="!(playing && volume > 0)" class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-surface-variant)]">radio</span>
                </div>
            </x-slot:icon>

            <x-slot:controls>
                <x-ui.buttons.form variant="ghost" size="sm-icon" x-on:click.stop="togglePlay()"
                                   title="پخش/توقف" aria-label="پخش/توقف">
                    <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]"
                          x-text="playing ? 'pause' : 'play_arrow'"></span>
                </x-ui.buttons.form>
            </x-slot:controls>

        </x-dashboard.navbars.dock>
    </template>
</div>

<div wire:key="feeds-lottery-draw" wire:ignore>
    <template x-teleport="body">
        <div
            x-show="draw"
            x-cloak
            x-transition.opacity
            x-layer="draw" x-layer-close="closeDraw()"
            @keydown.escape.window="closeDraw()"
            class="fixed inset-0 z-[90] flex flex-col overflow-hidden bg-[var(--md-sys-color-primary)]/60 text-[var(--md-sys-color-on-surface)]"
            role="dialog"
            aria-modal="true"
            aria-label="قرعه‌کشی"
            dir="rtl"
        >
            <div class="absolute inset-0 overflow-hidden flex flex-wrap content-center justify-center gap-4">
                <template x-for="balloon in balloons" :key="balloon.id">
                    <button type="button" class="lottery-balloon cursor-pointer transition-opacity" :class="balloon.popped && 'opacity-0'" :style="balloon.style" @click="burst(balloon)" aria-label="ترکاندن بادکنک">
                        <svg viewBox="0 0 64 92" class="w-16 h-24 md:w-20 md:h-28 drop-shadow-lg" aria-hidden="true">
                            <path d="M32 66C28 76 38 80 31 91" fill="none" stroke="currentColor" stroke-opacity=".4"/>
                            <path d="M32 2C14 2 4 16 4 31c0 17 16 31 28 33 12-2 28-16 28-33C60 16 50 2 32 2Z" fill="currentColor"/>
                            <path d="M28 70l4-7 4 7Z" fill="currentColor"/>
                            <ellipse cx="21" cy="20" rx="6" ry="10" transform="rotate(30 21 20)" fill="#fff" opacity=".45"/>
                        </svg>
                    </button>
                </template>
            </div>

            <div x-show="drawDim" x-transition.opacity.duration.500ms class="absolute inset-0 pointer-events-none bg-[radial-gradient(circle,transparent_110px,rgb(0_0_0/0.85)_320px)]"></div>

            <div class="group relative shrink-0 overflow-hidden w-[calc(100%-1.5rem)] max-w-3xl mx-auto my-3 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                <x-ui.card-bar/>
                <div class="flex items-center justify-between gap-3 flex-wrap p-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex items-center justify-center w-10 h-10 shrink-0 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)] text-[var(--md-sys-color-primary)]">
                        <span class="material-symbols-rounded text-[20px]" aria-hidden="true">celebration</span>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-[15px] md:text-lg font-bold tracking-tight truncate" x-text="draw?.title"></h2>
                        <p class="mt-0.5 text-[11px] md:text-xs text-[var(--md-sys-color-on-surface-variant)]" x-text="`${fa(draw?.people.length ?? 0)} نفر در قرعه · ${fa(presentCount(draw))} برنده${draw?.planned ? ` از ${fa(draw.planned)}` : ''} · برای انتخاب، یک بادکنک را بترکانید`"></p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 ms-auto">
                    <x-ui.buttons.view-toggle state="drawEffect" action="" responsive :modes="[['value' => 'count', 'icon' => 'timer', 'title' => 'شمارش معکوس'], ['value' => 'spot', 'icon' => 'highlight', 'title' => 'نورافکن']]"/>
                    <x-ui.buttons.form variant="tonal" size="sm-icon" class="!bg-[var(--md-sys-color-surface-variant)]" title="صدا" aria-label="صدا" x-on:click="drawMuted = !drawMuted">
                        <span class="material-symbols-rounded text-base" x-text="drawMuted ? 'volume_off' : 'volume_up'"></span>
                    </x-ui.buttons.form>
                    <x-ui.buttons.form variant="tonal" size="sm-icon" class="!bg-[var(--md-sys-color-surface-variant)]" icon="group" title="فهرست شرکت‌کنندگان" aria-label="فهرست شرکت‌کنندگان" x-on:click="$dispatch('open-modal', {name: 'lottery-people'})"/>
                    <x-ui.modals.close-button close="closeDraw()"/>
                </div>
                </div>
            </div>

            <div class="relative flex flex-wrap justify-center gap-2 px-3 pb-2 max-h-32 overflow-y-auto pointer-events-none">
                <template x-for="(winner, index) in (draw?.winners ?? [])" :key="winner.id">
                    <div class="flex items-center gap-2 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-3 py-1.5 text-sm md:text-lg pointer-events-auto">
                        <span class="font-bold" x-text="fa(index + 1) + '.'"></span>
                        <x-ui.avatar size="sm" x-bind:src="winner.avatar" alt=""/>
                        <span class="font-medium" :class="winner.absent && 'line-through opacity-60'" x-text="winner.name"></span>
                        <x-ui.buttons.form variant="tonal" size="sm" x-show="!winner.absent" x-on:click="markAbsent(winner.id)">غایب</x-ui.buttons.form>
                    </div>
                </template>
            </div>

            <div class="relative flex-1 min-h-0 pointer-events-none">
                <div x-show="draw && !draw.people.length" class="absolute inset-0 m-auto w-72 h-56 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                    <x-ui.empty icon="group_off" title="کسی در قرعه باقی نمانده است" fill/>
                </div>

                <div x-show="drawCount" class="absolute inset-0 grid place-items-center pointer-events-none">
                    <span class="text-9xl font-black text-[var(--md-sys-color-on-primary)] drop-shadow-lg" x-text="drawCount"></span>
                </div>

                <div x-show="drawWinner" x-transition class="absolute inset-0 grid place-items-center pointer-events-none">
                    <div class="rounded-2xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] px-10 py-6 text-center shadow-2xl">
                        <template x-if="drawWinner?.avatar">
                            <div class="flex justify-center mb-3">
                                <x-ui.avatar size="xl" x-bind:src="drawWinner.avatar" alt=""/>
                            </div>
                        </template>
                        <p class="text-3xl md:text-6xl font-black" x-text="drawWinner?.name"></p>
                        <p class="mt-2 text-sm">برندهٔ <span x-text="drawWinner?.order"></span></p>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <x-ui.modals.dialog name="lottery-people" title="هنوز در قرعه" icon="group">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <template x-for="(person, index) in (draw?.people ?? [])" :key="index">
                <div class="flex items-center gap-2 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-2 text-xs font-medium">
                    <x-ui.avatar size="sm" x-bind:src="person.avatar" alt=""/>
                    <span class="truncate" x-text="person.name"></span>
                </div>
            </template>
        </div>
    </x-ui.modals.dialog>
</div>

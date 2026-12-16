<div wire:key="profile-settings-layout-card" x-init="refreshLayoutState()" class="p-4 rounded-2xl bg-[var(--md-sys-color-surface)] space-y-3 shadow-sm">
    <div class="space-y-1">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">منو و چیدمان <span class="opacity-60">(این مرورگر)</span></p>
        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] opacity-70 max-md:hidden">برای دیدن تغییرات منو و ساعت، صفحه را تازه‌سازی کنید.</p>
    </div>

    <template x-for="choice in layoutChoices" :key="choice.field">
        <div class="space-y-3">
        <template x-if="choice.field === 'modalStyle'">
            <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">
                <x-dashboard.settings.toggle-row icon="play_circle" label="غیرفعال کردن انیمیشن همهٔ پنجره‌ها" color="amber" active="layout.simpleModals" action="setSimpleModals(!layout.simpleModals)"/>
            </div>
        </template>
        <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
            <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]" x-text="choice.title"></p>
            <div class="flex flex-wrap gap-2">
                <template x-for="option in choice.options" :key="option.value">
                    <x-ui.buttons.form variant="none" size="sm" @click="$data[choice.setter](option.value)"
                            x-bind:aria-pressed="layout[choice.field] === option.value"
                            x-bind:disabled="layout.simpleModals && choice.field.endsWith('Style')"
                            x-bind:class="layout[choice.field] === option.value ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)]'"
                            class="disabled:opacity-40 disabled:pointer-events-none"
                            x-text="option.label"></x-ui.buttons.form>
                </template>
                <template x-if="choice.field === 'modalStyle'">
                    <div class="flex items-center gap-2">
                        <span class="w-px h-5 bg-[var(--md-sys-color-outline-variant)]" aria-hidden="true"></span>
                        <x-ui.buttons.form variant="tonal" size="sm" icon="play_circle" @click="$wire.styleDemo = true">امتحان کنید</x-ui.buttons.form>
                    </div>
                </template>
                <template x-if="choice.field === 'dialogStyle'">
                    <div class="flex items-center gap-2">
                        <span class="w-px h-5 bg-[var(--md-sys-color-outline-variant)]" aria-hidden="true"></span>
                        <x-ui.buttons.form variant="tonal" size="sm" icon="play_circle" @click="$dispatch('open-modal', { name: 'profile-style-demo' })">امتحان کنید</x-ui.buttons.form>
                    </div>
                </template>
            </div>
        </div>
        </div>
    </template>

    <x-ui.modals.dialog name="profile-style-demo" title="نمونهٔ انیمیشن راهنما، منو و جستجو" icon="play_circle">
        <p class="text-sm text-[var(--md-sys-color-on-surface-variant)]">راهنماها، پنل‌ها و منوی اصلی با این سبک باز و بسته می‌شوند. برای مقایسه، سبک دیگری را انتخاب کنید و دوباره نمونه را باز کنید.</p>
    </x-ui.modals.dialog>

    <x-ui.modals.action wire:model="styleDemo" wire:key="profile-settings-style-demo" title="نمونهٔ انیمیشن فرم‌ها و پیام‌ها" :readonly="true">
        <p class="text-sm text-[var(--md-sys-color-on-surface-variant)]">این پنجره با سبک انتخاب‌شدهٔ شما باز و بسته می‌شود. برای مقایسه، سبک دیگری را انتخاب کنید و دوباره نمونه را باز کنید.</p>
    </x-ui.modals.action>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-1">
        <x-dashboard.settings.toggle-row icon="sort_by_alpha" label="مرتب‌سازی الفبایی منو" color="indigo" active="layout.sortAlpha" action="toggleMenuSortAlpha()"/>
        <x-dashboard.settings.toggle-row icon="unfold_less" icon-class="rotate-90" label="نمایش خلوت‌تر صفحه" color="teal" active="layout.declutter" action="setDeclutter(!layout.declutter)"/>
    </div>

    <x-ui.buttons.form @click="resetLayout()" variant="tonal" icon="restart_alt">
        بازنشانی منو و چیدمان
    </x-ui.buttons.form>
</div>

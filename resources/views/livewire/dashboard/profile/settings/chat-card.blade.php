<div wire:key="profile-settings-chat-card" x-init="refreshChatState()" class="p-4 rounded-2xl bg-[var(--md-sys-color-surface)] space-y-3 shadow-sm">
    <div class="space-y-1">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">گفتگو <span class="opacity-60">(این مرورگر)</span></p>
        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] opacity-70 max-md:hidden">اندازهٔ دکمه‌ها و اندازهٔ متن پیام‌ها همان لحظه تغییر می‌کند. برای دیدن سایر تغییرها، گفتگو را دوباره باز کنید.</p>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] flex items-center justify-between gap-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">اندازهٔ دکمه‌ها و آیکون‌ها در گفتگو</p>
        <x-ui.buttons.chat-scale/>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">نمایش گفتگو</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <template x-for="mod in chatModules" :key="mod.id">
                <div class="space-y-1">
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]" x-text="mod.label"></p>
                    <x-dashboard.settings.toggle-row icon="format_ink_highlighter" label="برجسته‌سازی و طرح پس‌زمینه" color="violet" active="chat[mod.id].isHighlighted" action="toggleChatLook(mod.id)"/>
                    <div x-show="chat[mod.id].isHighlighted" style="display:none" class="flex flex-wrap gap-2 px-3 pb-1">
                        @foreach($chatPatterns as $id => $label)
                            <x-ui.buttons.form variant="none" size="sm" @click="saveChatSetting(mod.id, 'backgroundPatternType', '{{ $id }}')"
                                    x-bind:aria-pressed="chat[mod.id].backgroundPatternType === '{{ $id }}'"
                                    x-bind:class="chat[mod.id].backgroundPatternType === '{{ $id }}' ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)]'">
                                {{ $label }}
                            </x-ui.buttons.form>
                        @endforeach
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">شدت رنگ پس‌زمینهٔ پیام‌های من</p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <template x-for="mod in chatModules" :key="'mine-' + mod.id">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]" x-text="mod.label"></p>
                    <x-ui.buttons.chat-scale
                        down="stepMine(mod.id, -1)" up="stepMine(mod.id, 1)" reset="saveChatSetting(mod.id, 'mineOpacity', 100)"
                        can-down="chat[mod.id].mineOpacity > 40" can-up="chat[mod.id].mineOpacity < 100" is-default="chat[mod.id].mineOpacity === 100"
                        text="mineLabel(mod.id)" down-title="کم‌رنگ‌تر کردن پس‌زمینه" up-title="پررنگ‌تر کردن پس‌زمینه" group-label="شدت رنگ پس‌زمینهٔ پیام‌های من" reset-title="بازگشت به رنگ پیش‌فرض"/>
                </div>
            </template>
        </div>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">فونت پیام‌ها</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach(['contact' => 'مخاطبین', 'channel' => 'کانال‌ها'] as $scope => $name)
                <x-ui.forms.select label="{{ $name }}" name="chat-font-{{ $scope }}" x-model="chat.{{ $scope }}.messageFont" x-on:change="saveChatSetting('{{ $scope }}', 'messageFont', $event.target.value)">
                    <option value="default">فونت پیش‌فرض برنامه</option>
                    @foreach($chatFonts as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-ui.forms.select>
            @endforeach
        </div>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">اندازهٔ متن پیام‌ها</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach(['contact' => 'مخاطبین', 'channel' => 'کانال‌ها'] as $scope => $name)
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">{{ $name }}</p>
                    <x-ui.buttons.chat-scale
                        down="stepTextSize('{{ $scope }}', -1)" up="stepTextSize('{{ $scope }}', 1)" reset="resetTextSize('{{ $scope }}')"
                        can-down="chat['{{ $scope }}'].fontStep > -1" can-up="chat['{{ $scope }}'].fontStep < 3" is-default="chat['{{ $scope }}'].fontStep === 0"
                        text="textSizeLabel('{{ $scope }}')" down-title="کوچک‌تر کردن متن پیام‌ها" up-title="بزرگ‌تر کردن متن پیام‌ها" group-label="اندازهٔ متن پیام‌ها" reset-title="بازگشت به اندازهٔ پیش‌فرض"/>
                </div>
            @endforeach
        </div>
    </div>

    <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] space-y-2">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">بستن خودکار نوار کناری</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <template x-for="mod in sidebarModules" :key="mod.id">
                <div class="space-y-1">
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]" x-text="mod.label"></p>
                    <x-dashboard.settings.toggle-row icon="view_sidebar" label="نوار کناری در شروع بسته باشد" color="indigo" active="sidebar[mod.id]" action="toggleSidebarDefault(mod.id)"/>
                </div>
            </template>
        </div>
    </div>

    <x-ui.buttons.form @click="resetChat()" variant="tonal" icon="restart_alt">
        بازنشانی گفتگو
    </x-ui.buttons.form>
</div>

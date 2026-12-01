<div wire:key="profile-settings-agent-card" class="space-y-5"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['revokeAgentToken' => true, 'revokeAllAgentTokens' => false]) }}"
     x-on:livewire:navigating.window="document.querySelectorAll('[data-secret]').forEach((el) => el.remove())"
     x-on:pagehide.window="document.querySelectorAll('[data-secret]').forEach((el) => el.remove())">

    <div wire:key="profile-agent-guide" x-data="{ open: false }">
        <x-ui.buttons.form variant="ghost" icon="menu_book" x-on:click="open = !open" x-bind:aria-expanded="open" class="!h-8 !px-2 text-[11px] font-bold">
            راهنمای اتصال
            <x-ui.badge class="!px-1.5 !py-0 !text-[10px]">{{ convertToPersian((string) array_sum(array_map('count', $agentGuide))) }}</x-ui.badge>
            <span class="material-symbols-rounded text-[16px] transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
        </x-ui.buttons.form>

        <div x-show="open" x-collapse x-cloak class="mt-2 flex flex-col gap-2 rounded-xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-low)] p-3">
            @foreach($agentGuide as $group => $steps)
                <div wire:key="profile-agent-guide-group-{{ $loop->index }}" class="flex items-start gap-1.5">
                    <span class="w-16 shrink-0 text-[10px] font-bold leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $group }}</span>
                    <div class="min-w-0 flex-1 space-y-2">
                        @foreach($steps as $step)
                            <div wire:key="profile-agent-guide-step-{{ $loop->parent->index }}-{{ $loop->index }}">
                                <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ $step['title'] }}</p>
                                <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $step['text'] }}</p>
                            </div>
                        @endforeach
                        @if($group === 'آزمایش')
                            <div wire:key="profile-agent-prompts" class="space-y-1">
                                @foreach($agentPrompts as $prompt)
                                    <div wire:key="profile-agent-prompt-{{ $loop->index }}" class="flex items-center justify-between gap-2">
                                        <p class="min-w-0 text-[11px] leading-6 text-[var(--md-sys-color-on-surface)]">{{ $prompt }}</p>
                                        <x-ui.buttons.copy :text="$prompt" message="کپی شد."/>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div wire:key="profile-agent-connection" x-data="{ client: 'claude' }" class="p-4 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container)]/40 space-y-3">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">تنظیمات اتصال</p>
        @php($agentFacts = array_filter($agentConnection, fn (array $row): bool => !isset($row['client'])))
        @php($agentClients = array_filter($agentConnection, fn (array $row): bool => isset($row['client'])))

        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @foreach($agentFacts as $index => $row)
                <div wire:key="profile-agent-connection-row-{{ $index }}" class="min-w-0 p-3 rounded-xl bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)] truncate">{{ $row['label'] }}</p>
                        <x-ui.buttons.copy :text="$row['value']" message="کپی شد."/>
                    </div>
                    <pre dir="ltr" class="font-mono text-[11px] text-left text-[var(--md-sys-color-on-surface-variant)] whitespace-pre-wrap break-all select-all">{{ $row['value'] }}</pre>
                </div>
            @endforeach
        </div>

        <div wire:key="profile-agent-client-select">
            <x-ui.forms.select label="برنامهٔ دستیار" name="agentClient" x-model="client" icon="smart_toy">
                <option value="claude">Claude Code</option>
                <option value="codex">OpenAI Codex</option>
                <option value="gemini">Gemini CLI</option>
                <option value="cursor">Cursor mcp.json</option>
                <option value="stdio">اتصال از طریق stdio</option>
            </x-ui.forms.select>
        </div>

        @foreach($agentClients as $index => $row)
            <div wire:key="profile-agent-connection-row-{{ $index }}" x-cloak x-show="client === '{{ $row['client'] }}'" class="p-3 rounded-xl bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)] truncate">{{ $row['label'] }}</p>
                    <x-ui.buttons.copy :text="$row['value']" message="کپی شد."/>
                </div>
                <pre dir="ltr" class="font-mono text-[11px] text-left text-[var(--md-sys-color-on-surface-variant)] whitespace-pre-wrap break-all select-all">{{ $row['value'] }}</pre>
            </div>
        @endforeach

        <p x-show="client === 'cursor' || client === 'stdio'" x-cloak class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)] opacity-70">نمونهٔ بالا را در فایل تنظیمات برنامه بگذارید و کلید دسترسی را جای &lt;token&gt; وارد کنید. پس از ساخت کلید، نمونهٔ آماده را می‌توانید از کادر کلید کپی کنید.</p>
        <p x-show="client !== 'cursor' && client !== 'stdio'" x-cloak class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)] opacity-70">همهٔ دستور را در Bash یا Git Bash اجرا کنید. وقتی «MCP token» ظاهر شد، کلید را وارد کنید و Enter بزنید. ترمینال کلید را پنهان نگه می‌دارد. <span x-show="client === 'codex'">Codex را از همان ترمینال اجرا کنید.</span></p>
    </div>

    <div class="p-4 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container)]/40 space-y-3">
        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">ساخت کلید دسترسی</p>

        @if($agentModules === [])
            <p wire:key="profile-agent-no-available-modules" class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">ساخت کلید پس از فعال شدن دست‌کم یک بخش برای اتصال دستیار در سازمان شما در دسترس است.</p>
        @endif

        @unless($agentEmailTrusted)
            <p wire:key="profile-agent-email-untrusted" class="text-[11px] leading-6 text-[var(--md-sys-color-error)]">ایمیل حساب شما هنوز توسط مدیر سامانه تأیید نشده است. تا آن زمان نمی‌توانید کلید بسازید و کلیدهای قبلی شما هم کار نمی‌کنند.</p>
        @endunless

        <form wire:key="profile-agent-form" wire:submit.prevent="createAgentToken" class="space-y-4">
            <x-ui.forms.input
                wire:model="agentForm.name"
                name="agentForm.name"
                label="نام کلید"
                icon="key_vertical"
                maxlength="60"
                mark
            />

            <div id="agentForm.abilities" class="space-y-4" wire:loading.attr="inert" wire:loading.class="opacity-60" wire:target="applyAgentPreset" x-data="{
                keys: @js(array_column($agentModules, 'key')),
                writable: @js(collect($agentModules)->where('writable', true)->pluck('key')->values()->all()),
                isWrite() { return this.$wire.agentForm.abilities.some(a => a.endsWith(':write')) },
                locked(k) { return this.isWrite() && !this.writable.includes(k) },
                chosen() { return this.keys.filter(k => this.$wire.agentForm.abilities.some(a => a.startsWith(k + ':'))) },
                toggle(k) { const c = this.chosen(); this.$wire.applyAgentPreset(this.$wire.agentForm.abilities.some(a => a.endsWith(':write')) ? 'write' : 'read', c.includes(k) ? c.filter(x => x !== k) : [...c, k]) }
            }">
                <div class="space-y-3">
                <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">سطح دسترسی<span class="text-[var(--md-sys-color-error)]"> *</span></p>
                <x-ui.buttons.tab-selector class="!mb-0" :tabs="[
                    ['id' => 'read', 'icon' => 'visibility', 'label' => 'فقط خواندن', 'alpine' => '$wire.applyAgentPreset(\'read\', chosen().length ? chosen() : null)', 'activeExpr' => '$wire.agentForm.abilities.length > 0 && !$wire.agentForm.abilities.some(a => a.endsWith(\':write\'))'],
                    ['id' => 'write', 'icon' => 'edit', 'label' => 'خواندن و نوشتن', 'alpine' => '$wire.applyAgentPreset(\'write\', chosen().length ? chosen() : null)', 'activeExpr' => '$wire.agentForm.abilities.some(a => a.endsWith(\':write\'))', 'condition' => $agentCanWrite],
                ]"/>
                <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">با «فقط خواندن»، دستیار فقط اطلاعات بخش‌های انتخاب‌شده را می‌خواند: {{ $agentReadSummary }}.@if($agentWriteSummary !== '') با «خواندن و نوشتن»، علاوه بر آن می‌تواند {{ $agentWriteSummary }}.@endif @if(in_array('announce', array_column($agentModules, 'key'), true)) اعلانات همیشه فقط‌خواندنی هستند.@endif</p>
                </div>
                @if(count($agentModules) > 1)
                    <div class="space-y-2">
                        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">بخش‌های مجاز</p>
                        <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">دستیار فقط در بخش‌هایی که انتخاب می‌کنید دسترسی دارد.</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($agentModules as $module)
                                <label wire:key="profile-agent-module-{{ $module['key'] }}" class="flex items-center gap-2 px-3 py-2 rounded-xl cursor-pointer transition-all hover:brightness-95 select-none bg-[var(--md-sys-color-surface-variant)]" x-bind:class="locked('{{ $module['key'] }}') ? '!cursor-not-allowed opacity-50 hover:!brightness-100' : ''">
                                    <x-ui.forms.checkbox x-bind:checked="chosen().includes('{{ $module['key'] }}')" x-bind:disabled="locked('{{ $module['key'] }}')" x-on:change="toggle('{{ $module['key'] }}')"/>
                                    <span class="text-sm text-[var(--md-sys-color-on-surface)]">{{ $module['label'] }}</span>
                                    @if($module['writable'])
                                        <x-ui.badge variant="info" class="!px-1.5 !py-0.5 !text-[10px]" x-cloak x-show="$wire.agentForm.abilities.some(a => a.endsWith(':write'))">+ نوشتن</x-ui.badge>
                                    @else
                                        <x-ui.badge class="!px-1.5 !py-0.5 !text-[10px]">فقط خواندن</x-ui.badge>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="space-y-2" x-show="$wire.agentForm.abilities.length" x-cloak>
                    <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">کارهایی که دستیار می‌تواند انجام دهد</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($agentAbilities as $option)
                            <x-ui.badge wire:key="profile-agent-ability-{{ $loop->index }}" variant="info" x-cloak x-show="$wire.agentForm.abilities.includes('{{ $option['value'] }}')">{{ $option['label'] }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
                @if($errors->has('agentForm.abilities') || $errors->has('agentForm.abilities.*'))
                    <p wire:key="profile-agent-abilities-error" class="mt-1 text-xs text-[var(--md-sys-color-error)] animate-alert-soft">{{ $errors->first('agentForm.abilities') ?: $errors->first('agentForm.abilities.*') }}</p>
                @endif
            </div>

            <x-ui.forms.select label="مدت اعتبار" name="agentForm.days" wire:model="agentForm.days" icon="schedule" mark>
                <option value="7">۷ روز</option>
                <option value="30">۳۰ روز</option>
                <option value="90">۹۰ روز</option>
            </x-ui.forms.select>

            <x-ui.quota-meter wire:key="profile-agent-capacity" label="کلیدهای فعال" aria="کلیدهای فعال" bar-key="profile-agent-capacity-bar" warn-key="profile-agent-capacity-warn" :used="$agentCapacity['used']" :cap="$agentCapacity['cap']" :pct="$agentCapacity['pct']" :tone="$agentCapacity['tone']" :warn="$agentCapacity['full'] ? 'برای ساخت کلید تازه، ابتدا یکی از کلیدهای فعال را لغو کنید.' : null"/>

            <div class="flex justify-end">
                <x-ui.buttons.form type="submit" icon="add" loading="createAgentToken" loading-text="در حال ساخت..." :disabled="$agentModules === [] || !$agentEmailTrusted">
                    ساخت کلید
                </x-ui.buttons.form>
            </div>
        </form>
    </div>

    @if($newToken)
        <div wire:key="profile-agent-new-token" data-secret class="p-4 rounded-2xl border-2 border-[var(--md-sys-color-error)]/30 bg-[var(--md-sys-color-error-container)]/30 space-y-3">
            <p class="text-xs font-bold text-[var(--md-sys-color-on-error-container)]">کلید دسترسی شما</p>
            <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">این کلید فقط همین بار نمایش داده می‌شود. پیش از بستن این بخش، آن را کپی کنید و در جای امن نگه دارید.</p>
            <div class="p-3 rounded-xl bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 flex items-center justify-between gap-2">
                <pre dir="ltr" class="min-w-0 font-mono text-[11px] text-left text-[var(--md-sys-color-on-surface)] whitespace-pre-wrap break-all select-all">{{ $newToken }}</pre>
                <x-ui.buttons.copy :text="$newToken" message="کلید کپی شد."/>
            </div>
            @foreach($agentSecretRows as $row)
                <div wire:key="profile-agent-secret-row-{{ $loop->index }}" class="p-3 rounded-xl bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)] truncate">{{ $row['label'] }}</p>
                        <x-ui.buttons.copy :text="$row['value']" message="کپی شد."/>
                    </div>
                    <pre dir="ltr" class="font-mono text-[11px] text-left text-[var(--md-sys-color-on-surface-variant)] whitespace-pre-wrap break-all select-all">{{ $row['value'] }}</pre>
                </div>
            @endforeach
            <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">برای اتصال از خط فرمان، کلید را وقتی ترمینال درخواست کرد وارد کنید.</p>
            <x-ui.buttons.form variant="tonal" icon="visibility_off" loading="dismissAgentToken" wire:click="dismissAgentToken">
                پنهان کردن کلید
            </x-ui.buttons.form>
        </div>
    @endif

    <div class="p-4 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container)]/40 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">کلیدهای دسترسی شما</p>
            @if($agentTokens !== [])
                <x-ui.buttons.form
                    wire:key="profile-agent-revoke-all"
                    variant="danger"
                    size="sm"
                    icon="delete"
                    loading="revokeAllAgentTokens"
                    x-on:click="{{ confirmDialog('revokeAllAgentTokens', 'لغو همهٔ کلیدها', 'با لغو همهٔ کلیدها، دسترسی دستیارهایی که از این کلیدها استفاده می‌کنند قطع می‌شود. همهٔ کلیدها لغو شوند؟', null, 'dispatch', 'danger') }}"
                >
                    لغو همهٔ کلیدها
                </x-ui.buttons.form>
            @endif
        </div>

        <div class="space-y-2" @if($agentPolling) wire:poll.15s.visible @endif>
            @forelse($agentTokens as $token)
                <div wire:key="profile-agent-token-{{ $token['id'] }}" class="p-3 rounded-xl bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="min-w-0 space-y-1.5">
                        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)] truncate">{{ $token['name'] }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($token['abilities'] as $label)
                                <x-ui.badge variant="info">{{ $label }}</x-ui.badge>
                            @endforeach
                            @if($token['waiting'])
                                <x-ui.badge wire:key="profile-agent-token-waiting-{{ $token['id'] }}" variant="warning" class="gap-1.5">در انتظار اتصال <x-ui.pulse-dot :show="true"/></x-ui.badge>
                            @elseif($token['connected'])
                                <x-ui.badge wire:key="profile-agent-token-connected-{{ $token['id'] }}" variant="success">استفاده شده</x-ui.badge>
                            @endif
                            <x-ui.badge :variant="$token['expired'] ? 'danger' : 'neutral'">{{ $token['expired'] ? 'پایان اعتبار در' : 'معتبر تا' }} {{ $token['expires'] }}</x-ui.badge>
                            @if($token['expiryNote'])
                                <x-ui.badge wire:key="profile-agent-token-expiry-{{ $token['id'] }}" variant="warning">{{ $token['expiryNote'] }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">آخرین استفاده: {{ $token['lastUsed'] }}</p>
                    </div>
                    <x-ui.buttons.form
                        variant="danger"
                        size="sm"
                        icon="delete"
                        loading="revokeAgentToken"
                        x-on:click="{{ confirmDialog('revokeAgentToken', 'لغو کلید', 'کلید «' . $token['name'] . '» لغو شود؟ دسترسی برنامه‌هایی که از این کلید استفاده می‌کنند قطع می‌شود.', $token['id'], 'dispatch', 'danger') }}"
                    >
                        لغو
                    </x-ui.buttons.form>
                </div>
            @empty
                <div wire:key="profile-agent-token-empty">
                    <x-ui.empty icon="smart_toy" title="هنوز کلید دسترسی ندارید" description="برای اتصال دستیار، از بخش بالا کلید بسازید."/>
                </div>
            @endforelse
        </div>
    </div>
</div>

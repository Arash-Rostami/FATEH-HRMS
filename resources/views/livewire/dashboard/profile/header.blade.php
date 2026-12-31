<div
    class="relative w-full overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
    <div class="absolute inset-0 pointer-events-none opacity-[0.5]">
        <div
            class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,color-mix(in_srgb,var(--md-sys-color-primary)_18%,transparent)_0%,transparent_35%),radial-gradient(circle_at_80%_0%,color-mix(in_srgb,var(--md-sys-color-tertiary)_14%,transparent)_0%,transparent_30%),radial-gradient(circle_at_50%_100%,color-mix(in_srgb,var(--md-sys-color-secondary)_12%,transparent)_0%,transparent_34%)]"></div>

        <div
            class="absolute inset-0 bg-[linear-gradient(to_right,rgba(0,0,0,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(0,0,0,0.035)_1px,transparent_1px)] [background-size:44px_44px] [mask-image:radial-gradient(circle_at_center,black_45%,transparent_100%)]"></div>

        <div class="absolute -top-24 -right-24 h-64 w-64 rounded-full bg-[var(--md-sys-color-primary)]/10"></div>
        <div class="absolute -bottom-20 -left-20 h-56 w-56 rounded-full bg-[var(--md-sys-color-tertiary)]/10"></div>

        <div class="absolute inset-0 opacity-[0.03] mix-blend-overlay"
             style="background-image: radial-gradient(circle at 1px 1px, var(--md-sys-color-on-surface) 1px, transparent 0); background-size: 12px 12px;">
        </div>
    </div>

    <div class="relative p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
        <div class="flex items-center gap-6 min-w-0">
            <div class="relative group shrink-0">
                <div
                    class="absolute inset-0 bg-gradient-to-tr from-[var(--md-sys-color-primary)] to-[var(--md-sys-color-tertiary)] rounded-2xl opacity-40"></div>

                <x-ui.avatar
                    title="تصویر پروفایل"
                    :existingImage="$avatarImage ?? null"
                    :alt="$user?->name ?? 'پروفایل'"
                    class="relative !w-20 !h-20 rounded-2xl shadow-md"
                />

                <div
                    class="absolute bottom-0 right-0 w-6 h-6 bg-[var(--md-sys-color-primary)] rounded-lg flex items-center justify-center"
                    title="{{ ($user?->is_active ?? true) ? 'وضعیت: فعال' : 'وضعیت: غیرفعال' }}">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-primary)]">
                        {{ ($user?->is_active ?? true) ? 'check' : 'close' }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-[var(--md-sys-color-on-surface)] truncate">
                        {{ $user?->name ?? '—' }}
                    </h1>
                    @if(!empty($position))
                        <span
                            class="px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] text-[10px] font-bold tracking-wide uppercase shrink-0">
                            {{ $position }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <span class="inline-flex items-center gap-1.5 text-xs text-[var(--md-sys-color-on-surface-variant)]"
                          title="{{ $user?->profile?->department?->tooltipLabel() }}">
                        <span class="material-symbols-rounded text-[16px] opacity-70">domain</span>
                        {{ $departmentName ?? '—' }}
                    </span>

                    @if(!empty($divisionName))
                        <span class="text-[var(--md-sys-color-on-surface-variant)]/50">|</span>
                        <span class="inline-flex items-center gap-1.5 text-xs text-[var(--md-sys-color-on-surface-variant)]"
                              title="واحد">
                            <span class="material-symbols-rounded text-[16px] opacity-70">account_tree</span>
                            {{ $divisionName }}
                        </span>
                    @endif

                    @if(!empty($sectionName))
                        <span class="text-[var(--md-sys-color-on-surface-variant)]/50">|</span>
                        <span class="inline-flex items-center gap-1.5 text-xs text-[var(--md-sys-color-on-surface-variant)]"
                              title="بخش">
                            <span class="material-symbols-rounded text-[16px] opacity-70">view_module</span>
                            {{ $sectionName }}
                        </span>
                    @endif

                    <span class="text-[var(--md-sys-color-on-surface-variant)]/50">|</span>

                    <span class="inline-flex items-center gap-1.5 text-xs text-[var(--md-sys-color-on-surface-variant)]">
                        <span class="material-symbols-rounded text-[16px] opacity-70">schedule</span>
                        مدت همکاری:
                        {{ $memberSince ?? '—' }}
                        @include('livewire.dashboard.tab.status.service-badges', ['badges' => $user?->profile?->serviceBadges(), 'variant' => 'inline'])
                    </span>
                    @if($user?->isFocusing())
                        <span wire:key="profile-header-focus" class="inline-flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] text-[10px] font-bold tracking-wide">
                                {{ $user->focusLabel() }}
                            </span>
                            <x-ui.buttons.form
                                type="button"
                                variant="ghost"
                                icon="close"
                                loading="deactivateFocusMode"
                                size="sm"
                                x-on:click="let snap = null; try { snap = JSON.parse(localStorage.getItem('focus-snapshot') || 'null') } catch (e) {} $wire.deactivateFocusMode(snap?.presence ?? null); $store.focus.active = false; $store.focus.clear(); if ($store.sound) $store.sound.globalHush = false; if (snap && $store.background) { if (snap.backgroundEnabled) $store.background.enabled = true; if (snap.patternEnabled) $store.background.patternEnabled = true } document.exitFullscreen?.(); try { localStorage.removeItem('focus-snapshot') } catch (e) {}"
                            >پایان</x-ui.buttons.form>
                        </span>
                    @endif
                </div>

                @if(!empty($bioSnippet))
                    <div wire:key="profile-header-bio" class="text-glide {{ mb_strlen($bioSnippet) > 60 ? 'is-long' : '' }} mt-2 text-xs text-[var(--md-sys-color-on-surface-variant)] opacity-90 max-w-md">
                        <span>{{ $bioSnippet }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div
            class="w-full sm:w-64 bg-[var(--md-sys-color-surface-container-highest)] rounded-xl p-4">
            <div class="flex justify-between items-end mb-2">
                <span class="text-xs font-semibold text-[var(--md-sys-color-on-surface-variant)] uppercase tracking-wider flex items-center gap-1">
                    تکمیل پروفایل
                    @if(!empty($missingFields))
                        <x-ui.hover-popover alignment="top-full right-0 mt-2 origin-top-right" width="w-64" surface="default">
                            <x-slot:trigger>
                                <span class="material-symbols-rounded text-[14px] normal-case tracking-normal font-normal text-[var(--md-sys-color-primary)]">info</span>
                            </x-slot:trigger>
                            <x-slot:body>
                                <div class="px-3 py-2.5 text-xs leading-relaxed text-[var(--md-sys-color-on-surface)] normal-case">
                                    <p class="font-bold mb-1.5">فیلدهای ناقص:</p>
                                    <ul class="space-y-1 list-disc pr-4">
                                        @foreach($missingFields as $field)
                                            <li wire:key="profile-missing-{{ $field['field'] ?? 'dept' }}" dir="auto">
                                                @if($field['field'])
                                                    <button type="button" class="text-right underline decoration-[var(--md-sys-color-primary)]/40 hover:decoration-[var(--md-sys-color-primary)]"
                                                            wire:click="jumpToMissing({{ (int) $field['step'] }}, '{{ $field['field'] }}')">
                                                        {{ $field['label'] }}
                                                    </button>
                                                @else
                                                    {{ $field['label'] }}
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </x-slot:body>
                        </x-ui.hover-popover>
                    @endif
                </span>
                <span class="text-lg font-bold text-[var(--md-sys-color-primary)]">
                    {{ convertToPersian((int) ($completion ?? 0)) }}%
                </span>
            </div>

            @php($firstMissing = collect($missingFields ?? [])->first(fn ($row) => filled($row['field'] ?? null)))
            @if($firstMissing)
                <button type="button" wire:key="profile-completion-jump" data-jump="{{ $firstMissing['field'] }}"
                        class="block w-full py-2 -my-2"
                        aria-label="رفتن به {{ $firstMissing['label'] }}"
                        wire:click="jumpToMissing({{ (int) $firstMissing['step'] }}, '{{ $firstMissing['field'] }}')">
                    <span class="block h-2 w-full rounded-full bg-[var(--md-sys-color-surface-variant)] overflow-hidden">
                        <span class="block h-full rounded-full bg-gradient-to-l from-[var(--md-sys-color-primary)] to-[var(--md-sys-color-tertiary)] transition-all duration-1000 ease-out"
                              style="width: {{ (int) ($completion ?? 0) }}%"></span>
                    </span>
                </button>
            @else
                <div wire:key="profile-completion-static" class="h-2 w-full rounded-full bg-[var(--md-sys-color-surface-variant)] overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-l from-[var(--md-sys-color-primary)] to-[var(--md-sys-color-tertiary)] transition-all duration-1000 ease-out"
                         style="width: {{ (int) ($completion ?? 0) }}%"></div>
                </div>
            @endif

            <p class="text-[11px] sm:text-xs text-[var(--md-sys-color-on-surface-variant)] mt-2.5 opacity-80 leading-relaxed">
                لطفاً برای دسترسی کامل به امکانات سیستم،

                <a href="?tab=info"
                   class="inline-flex items-center gap-1 text-[var(--md-sys-color-primary)] font-medium hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)] rounded">
                    اطلاعات پروفایل
                    <span class="material-symbols-rounded text-[14px]">arrow_right</span>
                </a>
                را تکمیل کنید.
            </p>
        </div>
    </div>

    <div wire:key="profile-header-quote" class="relative flex items-center gap-3 px-6 pb-4 sm:px-8">
        <span class="material-symbols-rounded shrink-0 text-2xl text-[var(--md-sys-color-primary)]">auto_stories</span>
        <div class="min-w-0 flex-1 overflow-hidden">
            @include('filament.widgets.dashboard', ['showOnPhone' => true])
        </div>
    </div>
</div>

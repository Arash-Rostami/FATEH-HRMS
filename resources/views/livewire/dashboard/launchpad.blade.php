@use('App\Services\Menu\BadgeLegendCatalog')
@php
    $takeover = ($openId !== null && $activeTab !== 'compact') || $embed;
    $switchTargets = "toggleView,switchTab('list'),switchTab('create'),switchTab('compact')";
@endphp
<div dir="rtl" x-data="launchpadPage" @keydown.escape.window="onEscape($event)" x-on:confirmation-confirmed.window="{{ confirmDialogListener(['delete' => true, 'deactivate' => true, 'confirmReplace' => false]) }}"
     class="animate-fade-page {{ $takeover ? 'w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] overflow-hidden' : 'w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto' }}">
    @if($unavailable !== null)
        <div wire:key="launchpad-unavailable" class="contents"><x-ui.empty icon="block" title="برنامه در دسترس نیست" :description="$unavailable"/></div>
    @elseif($embed && $openId !== null && $viewToken === null)
        <div wire:key="launchpad-embed-link" class="flex flex-col w-full h-full bg-[var(--md-sys-color-surface)]">
            <div class="p-2 flex shrink-0 flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">اگر صفحهٔ ورود سامانه را می‌بینید، «ورود دوباره» را بزنید.</span>
                <div class="flex items-center gap-1">
                    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="refresh" href="{{ route('launchpad.go', $openId) }}" target="launchpad-frame" aria-label="ورود دوباره" title="ورود دوباره"/>
                    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="open_in_new" href="{{ route('launchpad.go', $openId) }}" target="_blank" rel="noopener" aria-label="باز کردن در پنجره جدید" title="باز کردن در پنجره جدید"/>
                </div>
            </div>
            <iframe name="launchpad-frame" sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads" referrerpolicy="no-referrer" class="w-full flex-1 min-h-0 border-0 bg-white" title="نمایش برنامه" src="{{ route('launchpad.go', $openId) }}"></iframe>
        </div>
    @elseif($takeover && $viewToken !== null)
        <div wire:key="launchpad-viewer" class="contents">
            @if(!$embed)
                <x-ui.modals.max-backdrop/>
            @endif
            <div :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }" class="flex flex-col w-full h-full bg-[var(--md-sys-color-surface)]">
                @if(!$embed)
                    <div wire:key="launchpad-viewer-title" class="p-2 flex shrink-0 items-center justify-end gap-1">
                        @if($openFresh !== [])
                            @include('livewire.dashboard.launchpad.freshness')
                        @endif
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="arrow_forward" wire:click="close" x-on:click="if (max) toggleMaximize()" aria-label="بازگشت به فهرست برنامه‌ها" title="بازگشت به فهرست برنامه‌ها"/>
                        <x-ui.modals.maximize-button/>
                    </div>
                @elseif($openFresh !== [] && !$openFresh['ok'])
                    <div wire:key="launchpad-embed-stale" class="p-2 shrink-0"><x-ui.badge variant="warning">{{ $openFresh['text'] }}</x-ui.badge></div>
                @endif
                <iframe sandbox="allow-scripts" referrerpolicy="no-referrer" class="w-full flex-1 min-h-0 border-0 bg-white" title="نمایش برنامه" src="{{ route('launchpad.file', [$openId, $viewToken, config('launchpad.entry')]) }}"></iframe>
            </div>
        </div>
    @elseif(!$embed)
        <div wire:key="launchpad-module" class="max-w-[88rem] shell-full mx-auto page-wrapper flex flex-col gap-4">
            <x-ui.title icon="apps" title="پیشخوان برنامه‌ها" short="پیشخوان" :count="array_sum($this->counts)" countLabel="برنامه">
                <x-slot:actions>
                    <x-ui.buttons.module-links :active="$activeTab" :tabs="[
                        ['id' => 'list', 'icon' => 'table_rows', 'label' => 'فهرست', 'condition' => $activeTab !== 'compact', 'click' => 'window.attachBusy || $wire.switchTab(\'list\')'],
                        ['id' => 'create', 'icon' => 'add', 'label' => 'افزودن برنامه', 'condition' => $activeTab !== 'compact', 'click' => 'window.attachBusy || $wire.switchTab(\'create\')'],
                    ]"/>
                    <x-ui.buttons.title-more guide="launchpad">
                        <x-slot:actions>
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="contents"
                                     x-data="{ busy: 0 }"
                                     x-on:attach-busy.window="busy = Math.max(0, busy + ($event.detail.busy ? 1 : -1))"
                                     x-bind:inert="busy > 0">
                                <x-ui.buttons.view-toggle
                                    responsive
                                    state="$wire.activeTab"
                                    action="toggleView"
                                    :modes="[
                                        ['value' => 'compact', 'icon' => 'edit_note', 'title' => 'فشرده'],
                                        ['value' => 'list', 'match' => ['list', 'create'], 'icon' => 'table_rows', 'title' => 'کلاسیک'],
                                    ]"
                                />
                                </div>
                                @if($activeTab === 'compact' && $openId !== null)
                                    <x-ui.buttons.form wire:key="launchpad-compact-add" type="button" variant="tonal" size="sm-icon" icon="add" title="افزودن برنامه"
                                                       aria-label="افزودن برنامه" loading="close" wire:click="close"/>
                                @endif
                                <x-ui.buttons.form variant="ai" :href="asset('build/assets/docs/launchpad-artifact-guide.md')" download class="no-underline">دانلود راهنمای ساخت برنامه</x-ui.buttons.form>
                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="notifications" x-on:click="$dispatch('open-modal', { name: 'launchpad-badge-legend' })" title="راهنمای نشانگر اعلان" aria-label="راهنمای نشانگر اعلان"/>
                                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="help" x-on:click="$dispatch('open-modal', { name: 'launchpad-legend' })" title="راهنمای پیشخوان برنامه‌ها" aria-label="راهنمای پیشخوان برنامه‌ها"/>
                            </div>
                        </x-slot:actions>
                        <x-slot:menu>
                            <div x-on:click.stop x-data="{ busy: 0 }" x-on:attach-busy.window="busy = Math.max(0, busy + ($event.detail.busy ? 1 : -1))" x-bind:inert="busy > 0">
                                <x-ui.modals.menu-row icon="edit_note" label="نمای فشرده" role="menuitemradio" checked="$wire.activeTab === 'compact'" click="if ($wire.activeTab !== 'compact') { $wire.activeTab = 'compact'; $wire.toggleView('compact') }"/>
                                <x-ui.modals.menu-row icon="table_rows" label="نمای کلاسیک" role="menuitemradio" checked="$wire.activeTab !== 'compact'" click="if ($wire.activeTab === 'compact') { $wire.activeTab = 'list'; $wire.toggleView('list') }"/>
                            </div>
                            <div wire:key="launchpad-menu-links" class="hidden" data-declutter-menu-links>
                                @if($activeTab === 'create')
                                    <x-ui.modals.menu-row wire:key="launchpad-menu-list" icon="table_rows" label="فهرست" click="open = false; window.attachBusy || $wire.switchTab('list')"/>
                                @endif
                                @if($activeTab === 'list')
                                    <x-ui.modals.menu-row wire:key="launchpad-menu-create" icon="add" label="افزودن برنامه" click="open = false; window.attachBusy || $wire.switchTab('create')"/>
                                @endif
                            </div>
                            @if($activeTab === 'compact' && $openId !== null)
                                <x-ui.modals.menu-row wire:key="launchpad-menu-add" icon="add" label="افزودن برنامه" click="open = false; $wire.close()"/>
                            @endif
                            <x-ui.modals.menu-row icon="auto_awesome" ai label="دانلود راهنمای ساخت برنامه" :href="asset('build/assets/docs/launchpad-artifact-guide.md')" download/>
                            <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'launchpad-badge-legend' })"/>
                            <x-ui.modals.menu-row icon="help" label="راهنمای پیشخوان برنامه‌ها" click="open = false; $dispatch('open-modal', { name: 'launchpad-legend' })"/>
                        </x-slot:menu>
                    </x-ui.buttons.title-more>
                </x-slot:actions>
            </x-ui.title>
            <x-dashboard.modal.badge-legend
                name="launchpad-badge-legend"
                :items="[BadgeLegendCatalog::get('launchpad-controller')]"
            />
            <x-ui.modals.dialog name="launchpad-legend" title="راهنمای پیشخوان برنامه‌ها">
                @include('livewire.dashboard.launchpad.legend')
            </x-ui.modals.dialog>
            <div wire:key="launchpad-details-dialog" class="contents">
                <x-ui.modals.dialog name="launchpad-details" title="جزئیات برنامه">
                    @if($details !== [])
                        <div wire:key="launchpad-details-body" x-data="{ tab: 'info' }" x-on:open-modal.window="tab = 'info'" class="flex flex-col gap-4">
                            <x-ui.buttons.tab-selector :has-a11y="true" class="!mb-0" :tabs="[
                                ['id' => 'info', 'icon' => 'info', 'label' => 'مشخصات', 'alpine' => 'tab = \'info\'', 'activeExpr' => 'tab === \'info\''],
                                ['id' => 'access', 'icon' => 'lock_open', 'label' => 'دسترسی و داده', 'alpine' => 'tab = \'access\'', 'activeExpr' => 'tab === \'access\''],
                            ]"/>
                            <div wire:key="launchpad-details-info" x-show="tab === 'info'" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] divide-y divide-[var(--md-sys-color-outline-variant)]/40">
                                @foreach($details['rows'] as $i => [$label, $value])
                                    <div wire:key="launchpad-details-row-{{ $i }}" class="flex items-start justify-between gap-4 px-4 py-2.5 text-sm">
                                        <span class="shrink-0 font-semibold text-[var(--md-sys-color-on-surface-variant)]">{{ $label }}</span>
                                        <span dir="auto" class="min-w-0 break-words font-bold text-[var(--md-sys-color-on-surface)]">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div wire:key="launchpad-details-access" x-show="tab === 'access'" x-cloak class="flex flex-col gap-4">
                            <div class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] divide-y divide-[var(--md-sys-color-outline-variant)]/40">
                                @foreach($details['access'] as $i => [$label, $value])
                                    <div wire:key="launchpad-details-access-row-{{ $i }}" class="flex items-start justify-between gap-4 px-4 py-2.5 text-sm">
                                        <span class="shrink-0 font-semibold text-[var(--md-sys-color-on-surface-variant)]">{{ $label }}</span>
                                        <span dir="auto" class="min-w-0 break-words font-bold text-[var(--md-sys-color-on-surface)]">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                            @if($details['source'])
                                <div wire:key="launchpad-details-source" class="flex flex-col gap-2">
                                    <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">منبع داده</h4>
                                    <div class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] divide-y divide-[var(--md-sys-color-outline-variant)]/40">
                                        @foreach($details['source'] as $i => [$label, $value])
                                            <div wire:key="launchpad-details-source-row-{{ $i }}" class="flex items-start justify-between gap-4 px-4 py-2.5 text-sm">
                                                <span class="shrink-0 font-semibold text-[var(--md-sys-color-on-surface-variant)]">{{ $label }}</span>
                                                <span dir="auto" class="min-w-0 break-words font-bold text-[var(--md-sys-color-on-surface)]">{{ $value }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            </div>
                            @if($details['manage'])
                                <div wire:key="launchpad-details-edit" class="flex justify-end">
                                    <x-ui.buttons.form variant="tonal" icon="edit" loading="openEdit" wire:click="openEdit({{ $details['id'] }})">ویرایش</x-ui.buttons.form>
                                </div>
                            @endif
                        </div>
                    @endif
                </x-ui.modals.dialog>
            </div>
            @if($editId !== null)
                <div wire:key="launchpad-edit-dialog" class="contents">@include('livewire.dashboard.launchpad.edit')</div>
            @endif
            @if($activeTab !== 'compact')
                <div wire:key="launchpad-view-tabs" class="contents">
                    @if($activeTab === 'list')
                        <div wire:key="launchpad-list" wire:loading.remove wire:target="{{ $switchTargets }}" class="flex flex-col gap-3">@include('livewire.dashboard.launchpad.list')</div>
                    @else
                        <div wire:key="launchpad-create" wire:loading.remove wire:target="{{ $switchTargets }}" class="flex flex-col gap-3 w-full max-w-[88rem] mx-auto">@include('livewire.dashboard.launchpad.create')</div>
                    @endif
                </div>
            @else
                <div wire:key="launchpad-compact" wire:loading.remove wire:target="{{ $switchTargets }}" class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                    @if($openId !== null && $viewToken !== null)
                        <div wire:key="launchpad-compact-viewer" class="contents">
                            <x-ui.modals.max-backdrop/>
                            <div :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }" class="min-w-0 flex flex-col h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                                <div wire:key="launchpad-compact-viewer-title" class="p-2 flex shrink-0 items-center justify-end gap-1">
                                    @if($openFresh !== [])
                                        @include('livewire.dashboard.launchpad.freshness')
                                    @endif
                                    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="arrow_forward" wire:click="close" x-on:click="if (max) toggleMaximize()" aria-label="بازگشت به فهرست برنامه‌ها" title="بازگشت به فهرست برنامه‌ها"/>
                                    <x-ui.modals.maximize-button/>
                                </div>
                                <iframe sandbox="allow-scripts" referrerpolicy="no-referrer" class="w-full flex-1 min-h-0 border-0 bg-white" title="نمایش برنامه" src="{{ route('launchpad.file', [$openId, $viewToken, config('launchpad.entry')]) }}"></iframe>
                            </div>
                        </div>
                    @else
                        <div wire:key="launchpad-compact-empty" class="flex flex-col gap-4 min-w-0">
                            <x-ui.empty icon="apps" fill title="برنامه‌ای انتخاب نشده است" description="یک برنامه را از فهرست برنامه‌ها انتخاب کنید.">
                                <div class="flex justify-center">
                                    <div class="flex items-center gap-1.5 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">
                                        <span class="material-symbols-rounded text-[16px]">arrow_downward</span>
                                        افزودن برنامه
                                    </div>
                                </div>
                            </x-ui.empty>
                            <div wire:key="launchpad-compact-create" class="flex flex-col gap-3">@include('livewire.dashboard.launchpad.create')</div>
                        </div>
                    @endif
                    <aside wire:key="launchpad-compact-side" class="{{ $openId === null ? 'max-lg:order-first' : '' }} flex flex-col gap-2 lg:sticky lg:top-4 p-3 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                        @include('livewire.dashboard.launchpad.side')
                    </aside>
                </div>
            @endif
            <div wire:key="launchpad-switch-skeleton">
                <div wire:loading.flex wire:target="switchTab('list')" class="flex-col gap-3" role="status" aria-label="در حال بارگذاری فهرست">
                    <div class="md:hidden"><x-ui.loaders.skeleton.table-stripe :columns="3" :rows="5"/></div>
                    <div class="hidden md:block"><x-ui.loaders.skeleton.table-stripe :columns="6" :rows="6"/></div>
                </div>
                <div wire:loading.flex wire:target="switchTab('create')" class="flex-col gap-3" role="status" aria-label="در حال بارگذاری فرم">
                    <div class="flex flex-col gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm">
                        <x-ui.loaders.skeleton.bar width="w-1/2" height="h-5"/>
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-10" class="!rounded-xl"/>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
                        </div>
                    </div>
                </div>
                <div wire:loading.flex wire:target="switchTab('compact')" class="flex-col" role="status" aria-label="در حال بارگذاری نمای فشرده">
                    <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                        <div class="max-lg:order-2 flex flex-col gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm">
                            <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                            <div class="flex justify-end"><x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/></div>
                        </div>
                        <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                            @for($i = 0; $i < 4; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                            @endfor
                        </div>
                    </div>
                </div>
                <div wire:loading.flex wire:target="toggleView" class="flex-col gap-4" role="status" aria-label="در حال بارگذاری">
                    @if($activeTab === 'compact')
                        <div wire:key="launchpad-switch-toggle-list" class="contents">
                            <div class="md:hidden"><x-ui.loaders.skeleton.table-stripe :columns="3" :rows="5"/></div>
                            <div class="hidden md:block"><x-ui.loaders.skeleton.table-stripe :columns="6" :rows="6"/></div>
                        </div>
                    @else
                        <div wire:key="launchpad-switch-toggle-compact" class="contents">
                            <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                                <div class="max-lg:order-2 flex flex-col gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm">
                                    <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                                    <div class="flex justify-end"><x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/></div>
                                </div>
                                <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                                    @for($i = 0; $i < 4; $i++)
                                        <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                                    @endfor
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div wire:key="launchpad-embed-empty" class="contents"><x-ui.empty icon="block" title="برنامه در دسترس نیست"/></div>
    @endif
</div>

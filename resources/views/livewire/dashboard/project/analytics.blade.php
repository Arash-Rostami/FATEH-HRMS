@php
    $insights = $this->analyticsChartData;
    $boot = $presenter->analyticsBoot($insights);
    $summary = $this->reportSummary;
    $tabs = $boot['tabs'];
    $jsChartData = $boot['jsChartData'];
    $verdicts = $boot['verdicts'];
    $matrix = $boot['matrix'];
    $gatedCharts = ['labelsDistribution', 'departmentCompletion'];
    $tabItems = collect($tabs)->map(fn ($tab, $key) => ['id' => $key, 'icon' => $tab['icon'], 'label' => $tab['label'], 'alpine' => "switchTab('{$key}')", 'activeExpr' => "activeTab === '{$key}'"])->values()->all();
@endphp

<div class="flex flex-col gap-4" wire:key="analytics-{{ $activeProjectId }}" @project-analytics-refresh.window="$wire.refreshAnalytics()">
    @if((int) ($summary['total'] ?? 0) === 0)
        <div wire:key="analytics-empty" class="contents">
            <x-ui.empty icon="monitoring" title="هنوز داده‌ای برای تحلیل نیست" description="بعد از ثبت وظیفه در این پروژه، نمودارها اینجا نمایش داده می‌شوند"/>
        </div>
    @else
        <div wire:key="analytics-populated" class="contents">
        <section class="w-full flex flex-col gap-4" wire:key="analytics-charts-{{ crc32(json_encode($jsChartData)) }}"
                 x-data="projectAnalytics(@js($jsChartData), @js($presenter->chartConfigMap()), @js($tabs), @js($presenter->drillParamMap()), {{ $activeProjectId }}, @js(route('tasks')))"
                 x-init="init()">

            <x-ui.tools-panel wire:key="project-analytics-tools" :open="true" icon="monitoring" title="تحلیل‌ها" hint="بخش‌های تحلیل و شاخص‌های کلیدی">
            <x-ui.buttons.tab-selector :tabs="$tabItems" class="!mb-0 !shadow-none"/>

            <div class="flex flex-col gap-2.5 sm:flex-row">
                <div class="grid grid-flow-col auto-cols-fr gap-2.5 sm:contents">
                    @foreach($presenter->summaryKpis($summary) as $kpi)
                        @include('livewire.dashboard.project.analytics.kpi-tile', ['kpi' => $kpi, 'presenter' => $presenter])
                    @endforeach
                </div>
                @foreach($tabs as $tabKey => $tab)
                    <div x-show="activeTab === '{{ $tabKey }}'" x-cloak class="grid grid-flow-col auto-cols-fr gap-2.5 sm:contents">
                        @foreach($presenter->kpis($tabKey, $insights) as $kpi)
                            @include('livewire.dashboard.project.analytics.kpi-tile', ['kpi' => $kpi, 'presenter' => $presenter])
                        @endforeach
                    </div>
                @endforeach
            </div>
            </x-ui.tools-panel>

            @foreach($tabs as $tabKey => $tab)
                <div x-show="activeTab === '{{ $tabKey }}'" x-cloak class="flex flex-col gap-3">
                    <p class="text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)] px-1">{{ $verdicts[$tabKey] }}</p>

                    @if($tabKey === 'risk')
                        <div class="analytics-card rounded-2xl flex flex-col">
                            <header class="px-5 py-3.5 border-b border-[var(--md-sys-color-outline-variant)]/30 flex items-center gap-3 rounded-t-2xl shrink-0">
                                <div class="flex size-8 items-center justify-center rounded-lg bg-[var(--tool-amethyst-bg)] text-[var(--tool-amethyst-color)]">
                                    <span class="material-symbols-rounded text-base" aria-hidden="true">grid_view</span>
                                </div>
                                <h3 class="text-sm font-semibold text-[var(--md-sys-color-on-surface)]">کارها بر اساس اولویت و وضعیت</h3>
                            </header>
                            <div class="p-4 overflow-x-auto">
                                <table class="w-full text-xs border-separate border-spacing-1">
                                    <thead>
                                        <tr>
                                            <th class="text-left align-bottom pb-2 text-[var(--md-sys-color-on-surface-variant)] font-semibold"></th>
                                            @foreach($matrix['statuses'] as $s)
                                                <th class="text-center align-bottom pb-2 text-[var(--md-sys-color-on-surface-variant)] font-semibold whitespace-nowrap">{{ $s['label'] }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($matrix['priorities'] as $i => $p)
                                            <tr>
                                                <th class="text-left align-middle pr-2 py-1 text-[var(--md-sys-color-on-surface)] font-semibold whitespace-nowrap">{{ $p['label'] }}</th>
                                                @foreach($matrix['statuses'] as $j => $s)
                                                    @php($cell = $presenter->heatmapCell($matrix, $p['value'], $s['value']))
                                                    <td @class([
                                                            'text-center align-middle rounded-lg py-2.5 font-semibold transition-colors',
                                                            'text-[var(--md-sys-color-on-surface)]',
                                                            'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]' => $cell['isFire'],
                                                        ])
                                                        @if(!$cell['isFire'] && $cell['intensity'] > 0) style="background-color: color-mix(in srgb, var(--md-sys-color-primary) {{ $cell['intensity'] }}%, transparent)" @endif>
                                                        {{ $cell['count'] > 0 ? convertToPersian($cell['count']) : '·' }}
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @if(!empty($matrix['fire']))
                                    <p class="mt-3 text-[11px] text-[var(--md-sys-color-on-error-container)] flex items-center gap-1.5">
                                        <span class="material-symbols-rounded text-[14px]">local_fire_department</span>
                                        خانه‌های قرمز کارهای فوریِ شروع‌نشده یا در حال انجام هستند.
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($tab['charts'] as $chartKey)
                            @php($cfg = $presenter->chartConfig($chartKey))
                            @php($cdata = $jsChartData[$chartKey] ?? null)
                            @php($hasData = $cdata && !empty($cdata['labels']))
                            @if($hasData || !in_array($chartKey, $gatedCharts))
                                <div wire:key="project-analytics-card-{{ $chartKey }}" class="analytics-card rounded-2xl flex flex-col min-h-[300px]">
                                    <header class="px-5 py-3.5 border-b border-[var(--md-sys-color-outline-variant)]/30 flex items-center gap-3 rounded-t-2xl shrink-0">
                                        <div class="flex size-8 items-center justify-center rounded-lg bg-[var(--tool-amethyst-bg)] text-[var(--tool-amethyst-color)]">
                                            <span class="material-symbols-rounded text-base" aria-hidden="true">{{ $cfg['type'] === 'doughnut' ? 'donut_large' : ($cfg['type'] === 'line' ? 'show_chart' : 'bar_chart') }}</span>
                                        </div>
                                        <h3 class="text-sm font-semibold text-[var(--md-sys-color-on-surface)]">{{ $cfg['label'] }}</h3>
                                    </header>

                                    <p class="px-5 pt-3 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)] shrink-0">{{ $cfg['description'] }}</p>

                                    @if($hasData)
                                        <div wire:key="project-analytics-data-{{ $chartKey }}" class="relative w-full h-[280px] p-4 lg:p-5 flex items-center justify-center">
                                            <div class="h-full" :class="chartConfig['{{ $chartKey }}']?.type === 'doughnut' ? 'w-full max-w-[260px]' : 'w-full'">
                                                <canvas id="analytics-chart-{{ $chartKey }}" role="img" aria-label="{{ $cfg['label'] }}"></canvas>
                                            </div>
                                        </div>
                                    @else
                                        <div wire:key="project-analytics-nodata-{{ $chartKey }}" class="flex-1 flex items-center justify-center p-4">
                                            <x-ui.empty icon="hourglass_empty" title="داده کافی نیست" variant="list"/>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
        </div>
    @endif
</div>

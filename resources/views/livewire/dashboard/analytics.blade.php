<div
        dir="rtl"
        class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade"
       
>
    <div class="max-w-[88rem] mx-auto page-wrapper">

        <x-ui.title
                icon="analytics"
                title="تحلیل‌های سازمانی"
                :count="17"
                countLabel="نمودار"
        >
            <x-slot:actions>
                <x-ui.buttons.title-more guide="analytics">
                    <x-slot:actions>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'analytics-legend' })"
                            title="راهنمای تحلیل‌های سازمانی"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        <x-ui.modals.menu-row icon="help" label="راهنمای تحلیل‌های سازمانی" click="open = false; $dispatch('open-modal', { name: 'analytics-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-ui.modals.dialog name="analytics-legend" title="راهنمای تحلیل‌های سازمانی">
            @include('livewire.dashboard.analytics.legend')
        </x-ui.modals.dialog>

        <section class="w-full flex flex-col gap-5 lg:gap-6"
                 x-data="analytics(@js($chartData), @js($presenter->chartConfig()), @js($presenter->categories()))">

            <x-ui.tools-panel wire:key="analytics-category-panel" icon="category" title="دسته‌بندی نمودارها">
                <div class="[&_.md3-input-group>p]:sr-only">
                    <x-ui.forms.radio
                        label="دسته‌بندی"
                        name="analytics-category"
                        :options="collect($presenter->categories())->map(fn ($cat) => $cat['label'])->all()"
                        x-on:change="switchCategory($event.target.value)"
                        x-bind:checked="category === $el.value"
                    />
                </div>
            </x-ui.tools-panel>

            @foreach($presenter->categories() as $catKey => $cat)
                <div x-show="category === '{{ $catKey }}'" x-cloak
                     class="analytics-card group relative overflow-hidden animate-slide-up-fade rounded-2xl flex flex-col min-h-[420px]">
                    <x-ui.card-bar/>
                    <header class="px-5 py-4 border-b border-[var(--md-sys-color-outline-variant)]/20 flex flex-wrap items-center gap-3 shrink-0">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-[var(--tool-amethyst-bg)] text-[var(--tool-amethyst-color)]">
                            <span class="material-symbols-rounded text-base" aria-hidden="true">{{ $cat['icon'] }}</span>
                        </div>
                        <h2 class="text-sm font-semibold text-[var(--md-sys-color-on-surface)]">{{ $cat['label'] }}</h2>
                        <span class="text-[10.5px] font-medium text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1 ms-auto opacity-80"
                              title="زمان تهیهٔ قدیمی‌ترین داده در نمودارها">
                            <span class="material-symbols-rounded text-[13px]" aria-hidden="true">update</span>
                            به‌روزرسانی: {{ $snapshotAge === null ? 'زمان ثبت نشده' : ($snapshotAge === 0 ? 'لحظاتی پیش' : convertToPersian((string) $snapshotAge).' دقیقه پیش') }}
                        </span>
                    </header>

                    <div class="flex flex-wrap gap-2 px-5 pt-4 shrink-0">
                        @foreach($cat['modules'] as $moduleKey => $moduleLabel)
                            <button type="button" @click="switchModule('{{ $catKey }}', '{{ $moduleKey }}')"
                                    :class="activeModule.{{ $catKey }} === '{{ $moduleKey }}'
                                        ? 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]'
                                        : 'bg-[var(--md-sys-color-surface-variant)]/30 text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                                    class="animate-slide-up-fade animate-delay-{{ $loop->index * 100 }} rounded-lg px-3.5 py-1.5 text-xs font-medium transition-colors">
                                {{ $moduleLabel }}
                            </button>
                        @endforeach
                    </div>

                    <p class="px-5 pt-3 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)] shrink-0"
                       x-text="chartConfig[activeModule.{{ $catKey }}]?.description ?? ''"></p>

                    <div class="relative w-full h-[340px] p-4 lg:p-5 flex items-center justify-center">
                        <div x-show="typeof chartLoading !== 'undefined' && chartLoading" role="status" aria-label="در حال آماده‌سازی نمودار"
                             class="absolute inset-0 flex items-center justify-center p-4">
                            <x-ui.loaders.skeleton.bar height="h-full" class="motion-reduce:animate-none"/>
                        </div>
                        <p x-show="typeof chartError !== 'undefined' && chartError" x-cloak role="status" class="text-sm text-[var(--md-sys-color-error)]">
                            نمودار بارگذاری نشد؛ صفحه را دوباره باز کنید
                        </p>
                        <div class="h-full"
                             x-show="typeof chartError === 'undefined' || !chartError"
                             :class="[chartConfig[activeModule.{{ $catKey }}]?.type === 'doughnut' ? 'w-full max-w-[300px]' : 'w-full', { 'opacity-0': typeof chartLoading !== 'undefined' && chartLoading }]"
                             :aria-hidden="typeof chartLoading !== 'undefined' && chartLoading">
                            <canvas id="analytics-chart-{{ $catKey }}" role="img"
                                    aria-label="{{ $cat['label'] }}"></canvas>
                        </div>
                    </div>
                </div>
            @endforeach

        </section>
    </div>
</div>

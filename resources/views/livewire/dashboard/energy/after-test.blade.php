<div wire:key="energy-after-test" class="max-w-md mx-auto px-4">
    <div
        class="relative rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden">
        <x-ui.card-bar :active="true"/>
        <div class="p-8 flex flex-col items-center text-center gap-4">
            <div
                class="w-16 h-16 rounded-2xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] flex items-center justify-center">
                <span class="material-symbols-rounded text-[32px] font-fill">task_alt</span>
            </div>
            <div>
                <h3 class="text-base font-bold mb-1.5">پاسخ‌ها ثبت شد</h3>
                <p class="text-sm text-[var(--md-sys-color-on-surface-variant)] leading-relaxed">
                    پرسشنامهٔ این دوره تکمیل شد.<br>
                    برای دیدن امتیازها، «مشاهدهٔ نتایج» را بزنید.
                </p>
            </div>
            @if($this->cooldownDays !== null)
                <x-ui.badge wire:key="energy-cooldown" variant="secondary" class="gap-1.5 !font-bold whitespace-nowrap"
                     title="پرسشنامهٔ بعدی: ۲۵ روز پس از ثبت">
                    <span class="material-symbols-rounded text-[16px]">hourglass_bottom</span>
                    @if($this->cooldownDays === 0)
                        ثبت دورهٔ بعدی: امروز
                    @else
                        تا ثبت دورهٔ بعدی: {{ convertToPersian((string) $this->cooldownDays) }} روز
                    @endif
                </x-ui.badge>
            @endif
            <x-ui.buttons.form variant="tonal" icon="bar_chart" class="mt-2" x-on:click="activeTab='chart'">مشاهدهٔ نتایج</x-ui.buttons.form>
        </div>
    </div>
</div>

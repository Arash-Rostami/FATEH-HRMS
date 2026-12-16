                <div wire:key="reminder-tab-form" class="space-y-3" x-data="{ q: @entangle('form.title'), list: @js($this->suggestedTitles), open: false }">
                    <div class="relative">
                        <x-ui.forms.input label="عنوان" name="form.title" wire:model="form.title" mark x-on:focus="open = true" x-on:blur="setTimeout(() => open = false, 150)"/>
                        <div x-show="open && list.filter(s => s.toLowerCase().includes((q ?? '').toLowerCase())).length"
                             x-cloak
                             class="absolute z-10 mt-1 w-full bg-[var(--md-sys-color-surface)] border border-[var(--md-sys-color-outline-variant)]/30 rounded-xl shadow-lg max-h-40 overflow-y-auto">
                            <template x-for="s in list.filter(s => s.toLowerCase().includes((q ?? '').toLowerCase()))" :key="s">
                                <div @click="$wire.set('form.title', s); open = false" x-text="s" class="px-3 py-2 text-sm cursor-pointer hover:bg-[var(--md-sys-color-surface-container-high)]"></div>
                            </template>
                        </div>
                    </div>

                    <x-ui.forms.textarea label="یادداشت" name="form.notes" wire:model="form.notes" rows="2"/>

                    <x-ui.forms.date label="تاریخ سررسید" prefix="form.due" :startYear="jNow()" :endYear="jNow() + 5" :spaced="false"/>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-ui.forms.input label="ساعت" name="form.dueTime" type="time" wire:model="form.dueTime" mark/>
                        <x-ui.forms.select label="تکرار" name="form.recurs" wire:model="form.recurs">
                            @foreach(\App\Enums\ReminderRecurrence::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    <p class="text-right px-1 text-xs font-semibold text-[var(--md-sys-color-on-surface-variant)]">روش‌های اطلاع‌رسانی</p>
                    <div class="flex items-center justify-start gap-x-5 gap-y-2 px-1 text-xs flex-wrap">
                        @foreach($channelToggles as $ch)
                            <label class="flex items-center gap-1.5 {{ ($ch['disabled'] ?? false) ? 'opacity-40' : '' }}">
                                <x-ui.forms.checkbox :name="($ch['disabled'] ?? false) ? null : $ch['name']" :disabled="$ch['disabled'] ?? false"/>
                                {{ $ch['label'] }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs leading-5 text-[var(--md-sys-color-on-surface-variant)]">با بستن «پیام ثابت صفحه»، یادآوری انجام‌شده ثبت می‌شود.</p>
                </div>

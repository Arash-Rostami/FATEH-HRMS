<div x-show="formTab === 'info'" class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5">
    <div class="{{ $sectionHeaderClass }}">
        <span class="text-lg material-symbols-rounded">domain</span>
        ساختار سازمانی و پروژه
    </div>

    <x-ui.forms.select label="بخش سازمانی" name="form.departmentId" column-hint="department_id" wire:model.live="form.departmentId" :disabled="$isReadOnly">
        <option value="">انتخاب کنید</option>
        @foreach($departmentOptions as $code => $name)
            <option value="{{ $code }}">{{ $name }}</option>
        @endforeach
    </x-ui.forms.select>

    <x-ui.forms.select label="واحد (زیرمجموعه)" name="form.unit" wire:model="form.unit" :disabled="$isReadOnly">
        <option value="">انتخاب کنید</option>
        @foreach($availableUnits as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </x-ui.forms.select>

    <x-ui.forms.select label="بخش (زیرمجموعه)" name="form.section" wire:model="form.section" :disabled="$isReadOnly">
        <option value="">انتخاب کنید</option>
        @foreach($availableSections as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </x-ui.forms.select>

    <div class="space-y-1.5 md:col-span-2">
        <label class="{{ $labelClass }}">مسئول پیگیری</label>
        <x-dashboard.member-picker
            wire:key="taskboard-responsible-picker"
            model="form.responsibleUserId"
            mode="single"
            server
            noneLabel="بدون مسئول پیگیری"
            :candidates="$this->userPickerResults['candidates']"
            :hasMore="$this->userPickerResults['hasMore']"
            :deptOptions="$departmentOptions"
            nameKey="full_name"
            height="max-h-32"
            :disabled="$isReadOnly"
        />
        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">فردی که نتیجهٔ کار را پیگیری می‌کند؛ انتخاب او، مسئول انجام کار را عوض نمی‌کند. به وظیفه و گفتگوی آن هم دسترسی خواهد داشت.</p>
        @if($this->formProject)
            <p wire:key="taskboard-responsible-roster-hint" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">فقط اعضای پروژه نمایش داده می‌شوند.</p>
        @endif
    </div>

    <x-ui.forms.input
        label="نام نمایشی پروژه (اختیاری)"
        name="form.project"
        column-hint="project"
        wire:model="form.project"
        icon="folder"
        :disabled="$isReadOnly"
    />

    <x-ui.forms.input label="طرح" name="form.scheme" wire:model="form.scheme" icon="assignment" :disabled="$isReadOnly" />

    <p class="md:col-span-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">«نام نمایشی پروژه» فقط یک نام است و پروژه نمی‌سازد. برای اتصال وظیفه به یک پروژهٔ ثبت‌شده، از گزینهٔ «پروژه» در زبانهٔ «جزئیات وظیفه» استفاده کنید.</p>

    <div class="{{ $sectionHeaderClass }}">
        <span class="text-lg material-symbols-rounded">hub</span>
        این کار از کجا درخواست شده؟
    </div>

    <x-ui.forms.textarea label="دستهٔ منبع درخواست" name="form.actionSourceDomain" wire:model="form.actionSourceDomain" icon="hub" rows="2" :disabled="$isReadOnly" />

    <x-ui.forms.textarea label="منبع درخواست" name="form.actionSource" wire:model="form.actionSource" icon="hub" rows="2" :disabled="$isReadOnly" />
    <p class="md:col-span-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">این دو قسمت اختیاری‌اند. مثلاً دسته را «جلسه» و منبع را «جلسهٔ برنامه‌ریزی ۲۰ آبان» بنویسید تا بعداً کارهای آن جلسه را پیدا کنید.</p>

    <div class="md:col-span-2">
        <div class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] transition-all overflow-hidden">
            <button type="button"
                    @click="foldLabels = !foldLabels"
                    class="w-full flex items-center justify-between p-3.5 sm:p-4 text-right select-none focus:outline-none hover:bg-[var(--md-sys-color-surface-container-high)]/60 transition-colors">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-rounded text-lg text-[var(--md-sys-color-primary)]">label</span>
                    <span class="text-xs sm:text-sm font-bold text-[var(--md-sys-color-on-surface)]">برچسب‌ها</span>
                    <span x-show="labelsCount > 0" x-text="labelsCount"
                          class="px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] text-[11px] font-semibold"></span>
                </div>
                <span
                    class="material-symbols-rounded text-lg text-[var(--md-sys-color-outline)] transition-transform duration-200"
                    :class="{ 'rotate-180': foldLabels }">expand_more</span>
            </button>

            <div x-show="foldLabels" x-collapse
                 class="p-3.5 sm:p-4 space-y-3.5">
                <x-ui.forms.tags label="برچسب‌ها" name="form.labels" prefix="task-label" :tags="$form->labels" :max="10" :max-length="30" :suggestions="$this->labelOptions"
                                 add-action="addTaskLabel" remove-action="removeTaskLabel" :disabled="$isReadOnly"
                                 empty="هیچ برچسبی اختصاص داده نشده است."/>
                @if($allowedLabels = $this->formProject?->charter()->labels())
                    <p wire:key="taskboard-labels-allowed" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">برچسب‌های مجاز پروژه: {{ implode('، ', $allowedLabels) }}</p>
                @endif
            </div>
        </div>
    </div>
</div>

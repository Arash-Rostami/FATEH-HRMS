@php
    $errorClass = $presenter::FORM_ERROR_CLASS;
    $tabs = $presenter->projectFormTabs();
    $tabBadges = $presenter->projectFormTabBadges($projectForm->memberIds, $projectForm->customSchema);
    $defaultTab = $presenter->defaultProjectFormTab($tabs, $errors);
@endphp

<x-ui.modals.action
    :title="$isEditing ? 'ویرایش پروژه' : 'ایجاد پروژهٔ جدید'"
    wire:model="isFormOpen"
    :action="$isEditing ? 'updateProject' : 'createProject'"
    content-class="modal-docked"
>
    <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6" dir="rtl"
         x-data="{ tab: '{{ $defaultTab }}', ready: false }"
         x-effect="if (show && !ready) { setTimeout(() => { if (show) ready = true }, document.documentElement.hasAttribute('data-modal-simple') ? 200 : 1000) } else if (!show) { ready = false }"
         x-show="ready">

        <nav class="flex flex-wrap p-1 bg-[var(--md-sys-color-surface-container-highest)] rounded-2xl w-fit max-w-full mb-6">
            @foreach($tabs as $t)
                @php
                    $badgeCount = $tabBadges[$t['key']] ?? 0;
                @endphp
                <button
                    type="button"
                    @click="tab = '{{ $t['key'] }}'"
                    :class="tab === '{{ $t['key'] }}'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)]/60'"
                    class="relative px-3 py-2 sm:px-6 sm:py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all duration-300 flex items-center gap-1.5 sm:gap-2 shrink-0 whitespace-nowrap"
                >
                    <span class="material-symbols-rounded text-base sm:text-lg">{{ $t['icon'] }}</span>
                    {{ $t['label'] }}
                    @if($badgeCount > 0)
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap flex items-center justify-center bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]" :class="tab === '{{ $t['key'] }}' ? '!bg-[var(--md-sys-color-on-primary)]/20 !text-[var(--md-sys-color-on-primary)]' : ''">{{ $badgeCount }}</span>
                    @endif
                    @if($errors->hasAny($t['errors']))
                        <span wire:key="project-form-tab-error-dot-{{ $loop->index }}" class="w-1.5 h-1.5 rounded-full bg-[var(--md-sys-color-error)]"></span>
                    @endif
                </button>
            @endforeach
        </nav>

        @error('form')
        <div wire:key="project-form-error" class="{{ $errorClass }} mb-4 p-3 rounded-xl bg-[var(--md-sys-color-error-container)]"><span class="material-symbols-rounded text-sm">error</span><span>{{ $message }}</span></div>
        @enderror

        <div x-show="tab === 'details'" class="space-y-5">
            <x-ui.forms.input label="نام پروژه" name="projectForm.name" wire:model.live.debounce.600ms="projectForm.name" icon="workspaces" mark/>
            @if($this->hasDuplicateName)
                <p wire:key="project-form-duplicate-name" class="text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">پروژه‌ای با این نام دارید؛ می‌توانید ادامه دهید</p>
            @endif

            <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">اعضا</label>

            <x-dashboard.member-picker wire:key="project-form-members-candidates" model="projectForm.memberIds" :candidates="$isFormOpen ? $this->memberCandidates : []" height="h-72" bulk :dept-options="$this->deptOptions"/>
            @error('projectForm.memberIds') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            @unless($isEditing)
                <p wire:key="project-form-members-hint" class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">شما مدیر پروژه هستید و خودکار عضو گفتگوی پروژه می‌شوید</p>
            @endunless

            @if($isEditing)
                <div wire:key="project-form-owner" class="space-y-2">
                    <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">مالک پروژه</label>
                    <x-dashboard.member-picker model="projectForm.ownerId" mode="single" :candidates="$isFormOpen ? $this->ownerCandidates : []" :search="false" height="h-40"/>
                    @error('projectForm.ownerId') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
                    <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">با ذخیره، مدیریت پروژه به این فرد منتقل می‌شود و شما عضو پروژه می‌مانید. مالک تازه باید از اعضای فعال پروژه باشد</p>
                </div>
            @endif

            <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">واحدهای دارای دسترسی</label>

            <x-dashboard.member-picker
                wire:key="project-form-departments-picker"
                model="projectForm.departments"
                :candidates="collect($this->availableDepartments)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                height="h-60"
                placeholder="جستجوی واحد..."
                list-label="نمایش فهرست واحدها"
                no-result="واحدی با این نام یافت نشد"
                empty-title="واحدی برای انتخاب وجود ندارد"
            />
            @error('projectForm.departments') <p wire:key="project-form-departments-error" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p> @enderror
            @unless($isEditing)
                <p wire:key="project-form-departments-hint" class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">اعضای فعال واحدهای انتخاب‌شده به پروژه و گفتگوی آن دسترسی می‌گیرند؛ لازم نیست تک‌تک آن‌ها را انتخاب کنید</p>
            @endunless
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">با حذف نام یک نفر، اگر هنوز از راه واحدش عضو پروژه باشد، دسترسی او باقی می‌ماند. اگر دسترسی‌اش کاملاً برداشته شود، مسئولیت‌های باز او در پروژه نیز آزاد می‌شوند</p>
        </div>

        <div x-show="tab === 'settings'" class="space-y-5">
            <label class="flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all hover:brightness-95 select-none bg-[var(--md-sys-color-surface-variant)]">
                <x-ui.forms.checkbox name="projectForm.requiresApproval"/>
                <span class="text-sm text-[var(--md-sys-color-on-surface)]">انجام کار به تأیید مالک پروژه نیاز دارد</span>
            </label>
            @error('projectForm.requiresApproval') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ __('resources/project/strings.hints.requires_approval') }}</p>

            <x-ui.forms.input label="مهلت پیش‌فرض وظیفه (ساعت)" name="projectForm.slaHours" wire:model="projectForm.slaHours" icon="schedule" type="number"/>
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ __('resources/project/strings.hints.sla') }}</p>

            <x-ui.forms.input label="بایگانی خودکار پس از (روز)" name="projectForm.autoArchiveDays" wire:model="projectForm.autoArchiveDays" icon="inventory_2" type="number"/>
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ __('resources/project/strings.hints.auto_archive_days') }} بایگانی، وظیفه را از برد کنار می‌گذارد و آن را حذف نمی‌کند</p>

            <x-ui.forms.tags label="برچسب‌های مجاز وظایف" name="projectForm.labels" prefix="project-label" :tags="$projectForm->labels" :max="30" :max-length="30"
                             :suggestions="$this->projectLabelOptions" add-action="addProjectLabel" remove-action="removeProjectLabel"/>
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">اگر برچسبی اضافه کنید، برای برچسب‌های تازهٔ وظایف فقط همین فهرست قابل انتخاب است؛ برچسب‌های قبلی باقی می‌مانند. اگر خالی بگذارید، محدودیتی برای انتخاب برچسب نیست</p>

            <x-ui.forms.date
                label="مهلت نهایی پروژه (اختیاری)"
                prefix="projectForm.deadline"
                :startYear="jNow()"
                :endYear="jNow() + 5"
                :spaced="false"
            />
            <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ __('resources/project/strings.hints.deadline') }}</p>
            @foreach(['projectForm.deadlineYear', 'projectForm.deadlineMonth', 'projectForm.deadlineDay'] as $errorKey)
                @error($errorKey) <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            @endforeach

            @php
                $schemaCount = collect($projectForm->customSchema)->filter(fn ($row) => filled($row['key'] ?? null) || filled($row['label'] ?? null))->count();
                $settingsCount = collect($projectForm->extraSettings)->filter(fn ($row) => filled($row['key'] ?? null) || filled($row['value'] ?? null))->count();
                $advancedHint = collect([$schemaCount ? convertToPersian((string) $schemaCount).' فیلد' : null, $settingsCount ? convertToPersian((string) $settingsCount).' تنظیم' : null])->filter()->implode(' · ');
            @endphp
            <x-ui.tools-panel wire:key="project-form-advanced" icon="tune" title="تنظیمات پیشرفته" :hint="$advancedHint ?: null" :open="$errors->hasAny(['projectForm.customSchema*', 'projectForm.extraSettings*'])" x-effect="{{ $errors->hasAny(['projectForm.customSchema*', 'projectForm.extraSettings*']) ? 'toolsOpen = true' : '0' }}">
            <div class="space-y-2">
                <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">اطلاعات دلخواه وظایف</label>
                <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">
                    {{ __('resources/project/strings.hints.custom_schema') }} اگر اطلاعات اضافه‌ای لازم ندارید، این قسمت را خالی بگذارید.
                </p>

                @foreach($projectForm->customSchema as $i => $row)
                    <div class="flex items-center gap-2">
                        <div class="w-2/5">
                            <x-ui.forms.input label="نام انگلیسی (a-z، 0-9، _)" name="projectForm.customSchema.{{ $i }}.key" wire:model="projectForm.customSchema.{{ $i }}.key" dir="ltr"/>
                        </div>
                        <div class="flex-1">
                            <x-ui.forms.input label="عنوان نمایشی" name="projectForm.customSchema.{{ $i }}.label" wire:model="projectForm.customSchema.{{ $i }}.label"/>
                        </div>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="close" wire:click="removeSchemaRow({{ $i }})" aria-label="حذف"/>
                    </div>
                @endforeach

                <x-ui.buttons.form variant="tonal" icon="add" wire:click="addSchemaRow">افزودن فیلد</x-ui.buttons.form>

                @error('projectForm.customSchema') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">تنظیمات دیگر</label>
                <p class="max-md:hidden text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">
                    این بخش اختیاری است. برای تنظیمات آماده، نام دقیق را بنویسید: escalation_days یعنی چند روز پس از تأخیر به مسئول پیگیری خبر داده شود؛ due_soon_hours یعنی چند ساعت پیش از مهلت هشدار داده شود. برای این دو، مقدار را به صورت عدد وارد کنید. نام دلخواه، به‌تنهایی قابلیت تازه‌ای در برنامه ایجاد نمی‌کند.
                </p>

                @foreach($projectForm->extraSettings as $i => $row)
                    <div class="flex items-center gap-2">
                        <div class="w-2/5">
                            <x-ui.forms.input label="کلید (a-z، 0-9، _)" name="projectForm.extraSettings.{{ $i }}.key" wire:model="projectForm.extraSettings.{{ $i }}.key" dir="ltr"/>
                        </div>
                        <div class="flex-1">
                            <x-ui.forms.input label="مقدار" name="projectForm.extraSettings.{{ $i }}.value" wire:model="projectForm.extraSettings.{{ $i }}.value"/>
                        </div>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="close" wire:click="removeExtraSettingRow({{ $i }})" aria-label="حذف"/>
                    </div>
                @endforeach

                <x-ui.buttons.form variant="tonal" icon="add" wire:click="addExtraSettingRow">افزودن تنظیم</x-ui.buttons.form>

                @error('projectForm.extraSettings') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
            </x-ui.tools-panel>
        </div>
    </div>
</x-ui.modals.action>

@php
    $labelClass         = 'block text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2';
    $errorClass         = 'flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in';
    $sectionHeaderClass = 'md:col-span-2 flex items-center gap-2 text-[var(--md-sys-color-primary)] font-bold text-sm pb-2 border-b border-[var(--md-sys-color-outline-variant)]/30 mt-4 first:mt-0 mb-1';

    $defaultTab = $presenter->defaultTaskFormTab($presenter->taskFormTabs(), $errors);
    $people = $isModalOpen ? $this->userPickerResults : ['candidates' => [], 'hasMore' => false];
@endphp

<x-ui.modals.action
    wire:model="isModalOpen"
    wire:key="unified-task-modal"
    title="{{ $isReadOnly ? 'مشاهده وظیفه' : ($isEditMode ? 'ویرایش وظیفه' : 'ایجاد وظیفه جدید') }}"
    action="{{ $isEditMode ? 'updateTask' : 'createTask' }}"
    confirm-text="{{ $isEditMode ? 'ذخیره تغییرات' : 'ایجاد وظیفه' }}"
    cancel-text="انصراف"
    :readonly="$isReadOnly"
    content-class="modal-docked"
>
    <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6" dir="rtl"
         x-effect="if (show && !formReady) { formTab = '{{ $defaultTab }}'; syncFormArrays(); setTimeout(() => { if (show) formReady = true }, 200) } else if (!show) { formReady = false }"
         x-show="formReady">

        <x-ui.buttons.tab-selector wire:key="taskboard-form-tabs" :tabs="$presenter->taskFormTabItems($editingTaskId !== null, $editingTaskHasProject, $this->taskComments, $errors)"/>

        @error('form')
        <div wire:key="taskboard-form-error" class="{{ $errorClass }} mb-4">
            <span class="material-symbols-rounded text-[14px]">error</span>
            <span>{{ $message }}</span>
        </div>
        @enderror

        @if($editingTaskId && $this->editingTask?->ticket_id)
            <div wire:key="taskboard-ticket-banner"
                class="flex items-center gap-3 mb-5 px-4 py-3 rounded-2xl bg-[var(--md-sys-color-secondary-container)]/50 text-[var(--md-sys-color-on-secondary-container)] text-xs">
                <span class="material-symbols-rounded text-xl shrink-0 text-[var(--md-sys-color-secondary)]">support_agent</span>
                <span class="leading-relaxed">این وظیفه از یک درخواست پشتیبانی ساخته شده است. برای تغییر آن یا ارسال پیام، خود تیکت را باز کنید.</span>
            </div>
        @endif

        <div x-show="formTab === 'content'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-5">
            <x-ui.forms.input label="عنوان وظیفه" name="form.newTitle" wire:model="form.newTitle" icon="title" mark
                              :disabled="$isReadOnly" dir="auto"/>

            <x-ui.forms.textarea label="توضیحات" name="form.newDescription" wire:model="form.newDescription"
                                 icon="notes" rows="3" :disabled="$isReadOnly" :maximizable="!$isReadOnly" dir="auto"/>

            <div class="space-y-1.5">
                <label class="{{ $labelClass }}">مسئول انجام</label>
                <x-dashboard.member-picker
                    wire:key="taskboard-assignee-picker"
                    model="form.selectedAssignee"
                    mode="single"
                    server
                    noneLabel="ایجادکنندهٔ وظیفه"
                    :candidates="$people['candidates']"
                    :hasMore="$people['hasMore']"
                    :deptOptions="$departmentOptions"
                    nameKey="full_name"
                    height="max-h-40"
                    :disabled="$isReadOnly"
                />
                <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">این فرد کار را انجام می‌دهد. اگر کسی انتخاب نکنید، انجام کار با ایجادکنندهٔ وظیفه است.</p>
                @if($this->formProject)
                    <p wire:key="taskboard-roster-hint" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">فقط اعضای پروژه نمایش داده می‌شوند.</p>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @unless(tenantOff('projects'))
                <div class="space-y-1.5">
                <x-ui.forms.select wire:key="task-project-select-{{ $isModalOpen ? 'open' : 'closed' }}" label="پروژه (اختیاری)" name="form.projectId" wire:model.live="form.projectId"
                                   icon="folder" :disabled="$isReadOnly">
                    <option value="">بدون پروژه</option>
                    @foreach($isModalOpen ? $this->projectOptions : [] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-ui.forms.select>
                <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">با اتصال به پروژه، افراد مجاز آن پروژه هم وظیفه و گفتگوی آن را می‌بینند. قواعد مهلت و برچسب‌های پروژه نیز اعمال می‌شود.</p>
                </div>
                @endunless

                <x-ui.forms.select label="اولویت" name="form.priority" wire:model="form.priority" icon="flag"
                                   :disabled="$isReadOnly">
                    <option value="">بدون اولویت</option>
                    <option value="low">کم</option>
                    <option value="medium">متوسط</option>
                    <option value="high">بالا</option>
                    <option value="urgent">فوری</option>
                </x-ui.forms.select>
            </div>

            @if(!$isReadOnly && !$form->projectId && !tenantOff('projects'))
                <div wire:key="taskboard-levelup" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3.5">
                    @if($form->pendingProjectName)
                        <div wire:key="taskboard-levelup-pending" class="flex items-center gap-2 text-xs">
                            <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">workspaces</span>
                            <span class="flex-1">با ذخیرهٔ وظیفه، پروژهٔ «{{ $form->pendingProjectName }}» ساخته می‌شود و این وظیفه در آن قرار می‌گیرد.</span>
                            <x-ui.buttons.form variant="tonal" size="sm" wire:click="cancelPendingProject">لغو</x-ui.buttons.form>
                        </div>
                    @else
                        <div wire:key="taskboard-levelup-create" class="contents">
                        <x-ui.buttons.form variant="ghost" size="sm" icon="workspaces" wire:click="toggleLevelUpForm">
                            <span>ساخت پروژه از این وظیفه</span>
                            <span class="material-symbols-rounded text-base">{{ $showLevelUpForm ? 'expand_less' : 'expand_more' }}</span>
                        </x-ui.buttons.form>

                        @if($showLevelUpForm)
                            <div wire:key="taskboard-levelup-form" class="mt-3 space-y-3">
                                <x-ui.forms.input label="نام پروژه" name="levelUpForm.name" wire:model="levelUpForm.name" icon="workspaces" mark dir="auto"/>
                                @error('levelUpForm.name')
                                <div wire:key="taskboard-levelup-name-error" class="{{ $errorClass }}">
                                    <span class="material-symbols-rounded text-[14px]">error</span>
                                    <span>{{ $message }}</span>
                                </div>
                                @enderror
                                <div class="flex items-center justify-end gap-2">
                                    <x-ui.buttons.form variant="tonal" size="sm" wire:click="toggleLevelUpForm">انصراف</x-ui.buttons.form>
                                    <x-ui.buttons.form variant="primary" size="sm" loading="createProjectFromTask" wire:click="createProjectFromTask">ثبت</x-ui.buttons.form>
                                </div>
                            </div>
                        @endif
                        </div>
                    @endif
                </div>
            @endif

            <div>
                <x-ui.forms.date
                    label="مهلت انجام"
                    prefix="form.deadline"
                    :startYear="jNow()"
                    :endYear="jNow() + 5"
                    :disabled="$isReadOnly"
                    :spaced="false"
                />
                @if($sla = $presenter->deadlineSlaHours($this->formProject, $isReadOnly, $form->deadlineYear))
                    <p wire:key="taskboard-sla-hint" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1 mt-1">هنگام ساخت وظیفه یا تغییر پروژهٔ آن، اگر مهلت را خالی بگذارید، سامانه بر اساس زمان مجاز انجام کار در پروژه ({{ convertToPersian($sla) }} ساعت) مهلت را تعیین می‌کند؛ این مهلت از پایان پروژه دیرتر نمی‌شود.</p>
                @endif
                @error('form.deadline')
                <div wire:key="taskboard-deadline-error" class="{{ $errorClass }} mt-1.5">
                    <span class="material-symbols-rounded text-[14px]">error</span>
                    <span>{{ $message }}</span>
                </div>
                @enderror
            </div>
        </div>

        @include('livewire.dashboard.taskboard.detail-fields', [
            'availableUnits'    => $this->availableUnits,
            'availableSections' => $this->availableSections,
        ])

        @include('livewire.dashboard.taskboard.meta-fields')

        @include('livewire.dashboard.taskboard.checklist')

        @if($editingTaskId)
            <div wire:key="taskboard-reply-tab" x-show="formTab === 'reply'" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-4">
                @if($this->editingTask?->ticket_id)
                    <div wire:key="taskboard-reply-ticket"
                        class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-6 text-center space-y-3">
                        <div
                            class="w-12 h-12 rounded-2xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] flex items-center justify-center mx-auto">
                            <span class="material-symbols-rounded text-2xl">support_agent</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">پاسخ‌گویی از طریق تیکت
                                مبدأ</h4>
                            <p class="text-xs text-[var(--md-sys-color-on-surface-variant)] max-w-md mx-auto leading-relaxed">
                                این وظیفه از یک تیکت ایجاد شده است؛ تمامی گفتگوها و سوابق پاسخ‌دهی در همان تیکت ذخیره
                                می‌شوند.</p>
                        </div>
                        <x-ui.buttons.form variant="primary" icon="support_agent" wire:navigate href="{{ route('ths', ['open' => $this->editingTask->ticket_id]) }}">مشاهده و ارسال پاسخ در تیکت</x-ui.buttons.form>
                    </div>
                @else
                    <div wire:key="taskboard-reply-thread" class="contents">
                    <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-3">ایجادکننده، مسئول انجام، همکاران و مسئول پیگیری به این گفتگو دسترسی دارند. اگر وظیفه در پروژه باشد، افراد مجاز پروژه هم آن را می‌بینند. ارسال پیام، وضعیت وظیفه را عوض نمی‌کند.</p>

                    <div class="relative flex flex-col gap-3">
                        @if($this->taskComments->isNotEmpty())
                            <div wire:key="taskboard-reply-divider" class="absolute top-3 bottom-3 right-[13px] w-px bg-[var(--md-sys-color-outline-variant)] opacity-30"></div>
                        @endif

                        @forelse($this->taskComments as $reply)
                            @include('livewire.dashboard.taskboard.reply-row', ['reply' => $reply])
                        @empty
                            <div wire:key="taskboard-reply-empty" class="contents">
                                <x-ui.empty icon="forum" title="هنوز گفتگویی برای این وظیفه ثبت نشده است" />
                            </div>
                        @endforelse
                    </div>

                    @if($this->canReplyToTask)
                        <form wire:key="taskboard-reply-composer" wire:submit.prevent="postTaskReply"
                              x-data="{ uploading: false }" x-on:attach-busy="uploading = $event.detail.busy"
                              class="pt-3 border-t border-[var(--md-sys-color-outline-variant)]/30 space-y-3">
                            <div class="space-y-2">
                                <x-ui.forms.textarea label="پاسخ خود را بنویسید…" name="taskReplyForm.body" wire:model.defer="taskReplyForm.body" rows="3" dir="auto"/>

                                <x-ui.forms.attach wire:model="taskReplyForm.files"
                                                   :accept="uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text')"
                                                   :max-kb="config('uploads.document')"
                                                   :max-files="config('uploads.max_files.reply')"
                                                   mimes="PDF، Word، Excel، تصویر و Markdown"
                                                   :files="$taskReplyForm->files"
                                                   :error="collect($errors->get('taskReplyForm.files*'))->flatten()->all()"
                                                   remove="removeReplyAttachment"
                                                   clear="$set('taskReplyForm.files', [])" />

                                <div
                                    class="flex items-center justify-end gap-2 pt-2 border-t border-[var(--md-sys-color-outline-variant)]/30">
                                    <x-ui.buttons.form type="submit"
                                                       loading="postTaskReply"
                                                       x-bind:disabled="uploading"
                                                       wire:loading.attr="disabled"
                                                       wire:target="postTaskReply">
                                        ارسال پاسخ
                                    </x-ui.buttons.form>
                                </div>
                            </div>
                        </form>
                    @endif
                    </div>
                @endif
            </div>
        @endif

        @if($editingTaskId && !$editingTaskHasProject)
            <div wire:key="taskboard-history-tab" x-show="formTab === 'history'" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 class="flex flex-col gap-3">
                @forelse($this->taskHistory as $entry)
                    <div wire:key="task-history-{{ $entry['id'] }}" class="flex flex-col items-center gap-1 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:brightness-110 transition">
                            <span class="material-symbols-rounded text-[13px]">{{ $entry['icon'] }}</span>
                            <span dir="auto">{{ $entry['body'] }}</span>
                        </span>
                        <span class="block text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-60" title="{{ toJalali($entry['created_at']) }}"><span dir="auto">{{ $entry['user_name'] }}</span> · {{ toJalaliRelative($entry['created_at']) }}</span>
                    </div>
                @empty
                    <div wire:key="taskboard-history-empty" class="contents">
                        <x-ui.empty icon="timeline" title="هنوز تغییری برای این وظیفه ثبت نشده" variant="list"/>
                    </div>
                @endforelse
            </div>
        @endif
    </div>
</x-ui.modals.action>

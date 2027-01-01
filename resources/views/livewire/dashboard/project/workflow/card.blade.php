@php
    $isDraft = $wf->isDraft();
    $currentStep = $wf->currentStep();
    $totalSteps = count($wf->steps);
    $stepNumber = $workflowPresenter->stepNumber($wf);
    $canAct = $workflowPresenter->canAct($currentStep, $isOwner, (int) auth()->id());
    $isPopulated = $workflowPresenter->isPopulated($currentStep);
    $task = $workflowPresenter->populatedTask($currentStep, $batchedTasks);
@endphp

<div wire:key="workflow-card-{{ $wf->id }}" class="group group/wf relative overflow-hidden flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] p-4 sm:p-5 space-y-4 transition-all duration-300 ease-out shadow-sm">
    <x-ui.card-bar/>

    <!-- Header -->
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)] text-[var(--md-sys-color-primary)] shrink-0 transition-transform duration-300 group-hover/wf:scale-105">
                <span class="material-symbols-rounded text-[20px]">{{ $isDraft ? 'edit_document' : 'account_tree' }}</span>
            </div>
            <div class="min-w-0 pt-0.5">
                <p class="text-[14px] sm:text-[15px] font-bold text-[var(--md-sys-color-on-surface)] truncate tracking-tight">{{ $wf->name }}</p>
                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                    <x-ui.decor.status-pill :title="$isDraft ? 'پیش‌نویس' : 'در حال اجرا'" :color="$isDraft ? 'secondary' : 'primary'"/>

                    @if(!$isDraft)
                        <span wire:key="workflow-card-step-count-{{ $wf->id }}" class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] tabular-nums bg-[var(--md-sys-color-surface-container-highest)]">
                            {{ $workflowPresenter->stepCaption($wf, $templateAverages ?? []) }}
                        </span>
                    @endif

                    @if(!$isDraft && $workflowPresenter->isStuck($wf))
                        <span wire:key="workflow-card-stuck-{{ $wf->id }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[color-mix(in_srgb,var(--md-sys-color-error)_12%,transparent)] text-[11px] font-bold text-[var(--md-sys-color-error)] animate-alert-soft">
                            <span class="material-symbols-rounded text-[13px]">warning</span> معطل مانده
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if($isOwner)
            <div wire:key="workflow-card-owner-actions-{{ $wf->id }}" class="flex items-center gap-1 shrink-0 opacity-100 sm:opacity-50 group-hover/wf:opacity-100 transition-opacity duration-200">
                @if($isDraft)
                    <div wire:key="workflow-card-draft-actions-{{ $wf->id }}" class="contents">
                        <x-ui.buttons.form wire:click="openEditWorkflow({{ $wf->id }})" size="sm-icon" variant="tonal" icon="edit" title="ویرایش" aria-label="ویرایش"/>
                        <x-ui.buttons.form wire:click="startWorkflow({{ $wf->id }})" loading="startWorkflow" size="sm-icon" variant="tonal" icon="play_arrow" title="شروع چرخه" aria-label="شروع چرخه"/>
                    </div>
                @endif
                <x-ui.buttons.form wire:key="workflow-card-copy-{{ $wf->id }}" wire:click="runAgain({{ $wf->id }}, true)" size="sm-icon" variant="tonal" icon="content_copy" loading="runAgain" title="تکثیر چرخه (پیش‌نویس تازه)" aria-label="تکثیر چرخه"/>
                <x-ui.buttons.form wire:click="saveAsTemplate({{ $wf->id }})" size="sm-icon" variant="tonal" icon="bookmark_add" loading="saveAsTemplate" title="ذخیره به‌عنوان الگو" aria-label="ذخیره به‌عنوان الگو"/>
                <x-ui.buttons.form x-on:click="{{ confirmDialog('cancelWorkflow', 'لغو چرخه', 'اجرای این چرخه متوقف شود؟ وظیفهٔ ناتمام مرحلهٔ فعلی به حالت «توقف» می‌رود', $wf->id, 'dispatch', 'danger') }}" size="sm-icon" variant="tonal" icon="cancel" title="لغو چرخه" aria-label="لغو چرخه"/>
            </div>
        @endif
    </div>

    <!-- Body -->
    @if($isDraft)
        <div wire:key="workflow-card-draft-body-{{ $wf->id }}" class="flex flex-col items-center justify-center py-6 px-4 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] text-center animate-toast-in">
            <span class="material-symbols-rounded text-[28px] text-[var(--md-sys-color-on-surface-variant)] opacity-40 mb-2">linear_scale</span>
            <p class="text-[13px] font-medium text-[var(--md-sys-color-on-surface-variant)]">
                {{ convertToPersian($totalSteps) }} مرحله تعریف‌شده است.<br>چرخه هنوز اجرا نشده است. برای شروع مرحلهٔ اول، دکمهٔ <strong class="text-[var(--md-sys-color-primary)]">شروع</strong> را بزنید.
            </p>
        </div>
    @elseif($currentStep)
        <div wire:key="workflow-card-active-body-{{ $wf->id }}" class="flex flex-col space-y-4 pt-3 border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">

            <!-- Current Step Info Card -->
            <div class="relative flex items-center gap-3.5 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3">
                <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface)] text-[14px] font-black shrink-0">
                    {{ convertToPersian($stepNumber) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-bold text-[var(--md-sys-color-on-surface)] truncate">{{ $currentStep['label'] }}</p>
                    <p class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] mt-0.5 truncate">
                        <span class="material-symbols-rounded text-[14px] opacity-70">group</span>
                        مسئولان: {{ $workflowPresenter->assigneeNames($currentStep, $memberNames, (int) auth()->id()) }}
                    </p>
                </div>
            </div>

            <!-- Populated Task -->
            @if($isPopulated)
                <div wire:key="workflow-step-render-populated-{{ $wf->id }}" class="animate-toast-in">
                    @if($task && !$task->trashed())
                        <div wire:key="workflow-populated-task-live-{{ $wf->id }}" class="relative overflow-hidden rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3.5 transition-colors duration-300">
                            <div class="absolute inset-y-0 right-0 w-[3px] bg-[var(--md-sys-color-primary)]"></div>

                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-bold text-[var(--md-sys-color-primary)] truncate">{{ $task->title }}</p>
                                    <p class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] mt-1.5 truncate">
                                        <span class="material-symbols-rounded text-[14px]">person</span> {{ $task->assignee?->name ?? '—' }}
                                        @if($task->deadline)
                                            <span class="opacity-40 select-none">•</span>
                                            <span class="material-symbols-rounded text-[14px]">event</span> {{ toJalali($task->deadline, 'j F Y') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="shrink-0 scale-90 origin-top-left -mt-1 -ml-1">
                                    <x-ui.decor.status-pill :state="$taskBoardPresenter->columnState($task->status)"/>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 border-t border-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] pt-2.5 mt-3">
                                <a href="{{ route('tasks', ['open' => $task->id]) }}" wire:navigate dir="auto" class="inline-flex items-center gap-1 text-[12px] font-bold text-[var(--md-sys-color-primary)] hover:text-[color-mix(in_srgb,var(--md-sys-color-primary)_80%,black)] hover:underline active:scale-[0.97] transition-all">
                                    باز کردن وظیفه <span class="material-symbols-rounded text-[16px]">arrow_forward</span>
                                </a>
                                @if($isOwner)
                                    <x-ui.buttons.form variant="danger" size="sm" icon="fast_forward" x-on:click="{{ confirmDialog('forceAdvance', 'عبور از مرحلهٔ فعلی', 'بدون تکمیل کار این مرحله ادامه می‌دهید؟ وظیفهٔ ناتمام آن متوقف می‌شود؛ اگر آخرین مرحله باشد، چرخه پایان می‌یابد', [$wf->id, $wf->current_step], 'dispatch', 'danger') }}">عبور از مرحلهٔ فعلی</x-ui.buttons.form>
                                @endif
                            </div>
                        </div>
                    @else
                        <div wire:key="workflow-populated-task-deleted-{{ $wf->id }}" class="flex items-center justify-between gap-2 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-error)_5%,transparent)] p-3">
                            <span class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--md-sys-color-error)]">
                                <span class="material-symbols-rounded text-[16px]">delete_forever</span>
                                وظیفهٔ این مرحله حذف شده است.
                            </span>
                            @if($isOwner)
                                <x-ui.buttons.form variant="tonal" size="sm" x-on:click="{{ confirmDialog('forceAdvance', 'عبور از مرحلهٔ فعلی', 'بدون تکمیل کار این مرحله ادامه می‌دهید؟ وظیفهٔ ناتمام آن متوقف می‌شود؛ اگر آخرین مرحله باشد، چرخه پایان می‌یابد', [$wf->id, $wf->current_step], 'dispatch', 'danger') }}">عبور از مرحلهٔ فعلی</x-ui.buttons.form>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Approval Box -->
            @elseif(($currentStep['type'] ?? 'action') === 'approval')
                @if($canAct)
                    <div wire:key="workflow-step-render-approval-{{ $wf->id }}" class="flex flex-col gap-3 animate-toast-in">
                        <x-ui.forms.input label="دلیل تأیید یا رد (اختیاری)" maxlength="1000" name="stepNotes.{{ $wf->id }}" wire:model="stepNotes.{{ $wf->id }}"/>
                        <div class="flex items-center gap-2">
                            <x-ui.buttons.form wire:click="advanceStep({{ $wf->id }}, {{ $wf->current_step }}, true)" icon="check_circle" class="flex-1 justify-center">تأیید و ادامه</x-ui.buttons.form>
                            <x-ui.buttons.form x-on:click="{{ confirmDialog('advanceStep', 'رد و بازگشت', 'این مرحله رد و بازگردانده شود؟', [$wf->id, $wf->current_step, false], 'dispatch', 'danger') }}" variant="danger" icon="undo" class="flex-1 justify-center">رد و بازگشت</x-ui.buttons.form>
                        </div>
                    </div>
                @endif

                <!-- Action Box -->
            @else
                @if($canAct)
                    <div wire:key="workflow-step-render-action-{{ $wf->id }}" class="flex flex-col gap-3 animate-toast-in">
                        <x-ui.forms.input label="گزارش اقدام (اختیاری)" maxlength="1000" name="stepNotes.{{ $wf->id }}" wire:model="stepNotes.{{ $wf->id }}"/>
                        <x-ui.buttons.form wire:click="advanceStep({{ $wf->id }}, {{ $wf->current_step }}, true)" icon="task_alt" class="w-full justify-center">تکمیل و ادامه</x-ui.buttons.form>
                    </div>
                @endif
            @endif

            <!-- Reassign Module -->
            @if($canAct)
                <div wire:key="workflow-reassign-trigger-{{ $wf->id }}" class="pt-1">
                    @if($reassigningWorkflowId === $wf->id)
                        <div wire:key="workflow-reassign-open-{{ $wf->id }}" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3 space-y-2.5 animate-toast-in">
                            <div class="bg-[var(--md-sys-color-surface)] rounded-xl p-1 min-h-[40px]">
                                <x-dashboard.member-picker wire:key="workflow-reassign-picker-{{ $wf->id }}" model="reassignSelection.{{ $wf->id }}" :candidates="$memberCandidates" :dept-options="$this->deptOptions" bulk rounded="rounded-xl" size="sm"/>
                            </div>
                            <div class="flex items-center gap-2 pt-1">
                                <x-ui.buttons.form wire:click="closeReassign" variant="tonal" class="flex-1 justify-center">انصراف</x-ui.buttons.form>
                                <x-ui.buttons.form wire:click="reassignStep({{ $wf->id }})" variant="tonal" icon="task_alt" class="flex-1 justify-center">ثبت مسئولان مرحله</x-ui.buttons.form>
                            </div>
                        </div>
                    @else
                        <x-ui.buttons.form wire:key="workflow-reassign-closed-{{ $wf->id }}" wire:click="openReassign({{ $wf->id }})" variant="tonal" size="sm" icon="manage_accounts">تغییر مسئولان مرحله</x-ui.buttons.form>
                    @endif
                </div>
            @endif

            <!-- Log History -->
            @if(!empty($wf->step_log))
                <div wire:key="workflow-log-{{ $wf->id }}" x-data="{ open: false }" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] overflow-hidden mt-2">
                    <button type="button" @click="open = !open" :aria-expanded="open" class="w-full flex items-center justify-between cursor-pointer p-3 select-none hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_4%,transparent)] transition-colors">
                        <span class="flex items-center gap-1.5 text-[12px] font-bold text-[var(--md-sys-color-on-surface)]">
                            <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-on-surface-variant)]">history</span>
                            تاریخچه مراحل ({{ convertToPersian(count($wf->step_log)) }})
                        </span>
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </button>

                    <ul x-show="open" x-collapse x-cloak class="px-4 pb-4 space-y-3 border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)] pt-3">
                        @foreach(array_reverse($wf->step_log) as $entry)
                            <li class="relative pl-3 flex flex-col gap-1 text-[12px] text-[var(--md-sys-color-on-surface-variant)] border-r-2 border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] pr-3">
                                <span class="font-bold text-[var(--md-sys-color-on-surface)]">
                                    «{{ $wf->steps[$entry['step']]['label'] ?? '—' }}»
                                    <span class="font-medium text-[var(--md-sys-color-on-surface-variant)] text-[11px] mr-1">توسط {{ $batchedUserNames[$entry['completed_by']] ?? 'کاربر حذف‌شده' }}</span>
                                </span>

                                <div class="flex items-center gap-2.5 text-[10px]">
                                    @if(($entry['approved'] ?? true) === false)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-[color-mix(in_srgb,var(--md-sys-color-error)_12%,transparent)] text-[var(--md-sys-color-error)] font-bold">رد شد</span>
                                    @endif
                                    @if($entry['forced'] ?? false)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-[color-mix(in_srgb,var(--md-sys-color-warning)_15%,transparent)] text-[var(--md-sys-color-warning)] font-bold">با تصمیم مدیر</span>
                                    @endif
                                    @if(!empty($entry['event']))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_25%,transparent)] text-[var(--md-sys-color-on-surface-variant)] font-bold">{{ ['reassigned' => 'تغییر مسئولان', 'task_detached' => 'جداشدن وظیفه', 'project_deleted' => 'لغو با حذف پروژه', 'restored' => 'بازیابی'][$entry['event']] ?? $entry['event'] }}</span>
                                    @endif
                                    <span class="opacity-70 flex items-center gap-1 font-medium">
                                        <span class="material-symbols-rounded text-[12px]">schedule</span>
                                        {{ toJalaliRelative($entry['completed_at']) }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    @endif
</div>

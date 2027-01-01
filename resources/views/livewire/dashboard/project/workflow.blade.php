@php
    $isOwner = $this->isOwner;
    $activeWorkflows = $this->activeWorkflows;
    $historyWorkflows = $this->historyWorkflows;
    $templates = $this->templates;
    $memberCandidates = $this->memberCandidates;
    $memberNames = $workflowPresenter->memberNames($memberCandidates);
    $batchedTasks = $this->batchedTasks;
    $batchedUserNames = $this->batchedUserNames;
    $templateAverages = $this->templateAverages;
@endphp

<div class="flex flex-col gap-4" wire:key="workflow-{{ $activeProjectId }}" @project-workflow-refresh.window="$wire.refreshWorkflow()" x-on:confirmation-confirmed.window="{{ confirmDialogListener(['cancelWorkflow' => true, 'forceAdvance' => 'spread', 'advanceStep' => 'spread']) }}">
    <div class="flex flex-wrap items-center gap-2">
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">چرخه‌های کاری</p>
            <p class="text-xs text-[var(--md-sys-color-on-surface-variant)]">کار را به چند مرحله تقسیم کنید و برای هر مرحله مسئول بگذارید. پس از پایان هر مرحله، نوبت مرحلهٔ بعد می‌رسد</p>
        </div>

        @if($isOwner)
            <div wire:key="workflow-owner-toolbar" class="flex flex-wrap items-center gap-2">
                @if($templates->isNotEmpty())
                    <div wire:key="workflow-apply-template" class="flex items-center gap-2">
                        <div class="w-40">
                            <x-ui.forms.select label="انتخاب الگوی چرخه" name="selectedTemplateId" wire:model="selectedTemplateId">
                                <option value=""></option>
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}">{{ $template->name }}{{ $template->avg_days ? ' · میانگین ' . convertToPersian($template->avg_days) . ' روز' : '' }}</option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                        <x-ui.buttons.form wire:click="applyTemplate" loading="applyTemplate" variant="tonal" icon="content_copy" size="sm-icon" title="ساخت پیش‌نویس از الگو" aria-label="ساخت پیش‌نویس از الگو"/>
                    </div>
                @endif

                <x-ui.buttons.form wire:click="openNewWorkflow" icon="add_circle">چرخه جدید</x-ui.buttons.form>
            </div>
        @endif
    </div>

    @if($isEditorOpen)
        <div wire:key="workflow-editor" class="contents">
            @include('livewire.dashboard.project.workflow.editor', ['memberCandidates' => $memberCandidates])
        </div>
    @endif

    @if($activeWorkflows->isEmpty() && !$isEditorOpen)
        @php($emptyDescription = $isOwner ? '«چرخه جدید» را بزنید و مراحل کار را مشخص کنید. می‌توانید از یک الگو هم شروع کنید' : 'مدیر پروژه' . ($this->ownerName ? " ({$this->ownerName})" : '') . ' می‌تواند یک چرخهٔ کاری تعریف کند. گفتگوی تیم و وظایف را از برگه‌های بالا ببینید')
        <div wire:key="workflow-active-empty" class="contents">
            <x-ui.empty icon="conversion_path" title="چرخهٔ کاری تعریف نشده است" :description="$emptyDescription"/>
        </div>
    @else
        <div wire:key="workflow-active-list" class="space-y-3">
            @foreach($activeWorkflows as $wf)
                @include('livewire.dashboard.project.workflow.card', [
                    'wf' => $wf,
                    'isOwner' => $isOwner,
                    'memberCandidates' => $memberCandidates,
                    'memberNames' => $memberNames,
                    'batchedTasks' => $batchedTasks,
                    'batchedUserNames' => $batchedUserNames,
                    'taskBoardPresenter' => $taskBoardPresenter,
                    'workflowPresenter' => $workflowPresenter,
                    'templateAverages' => $templateAverages,
                ])
            @endforeach
        </div>
    @endif

    @if($historyWorkflows->isNotEmpty())
        @include('livewire.dashboard.project.workflow.history', ['historyWorkflows' => $historyWorkflows, 'isOwner' => $isOwner])
    @endif
</div>

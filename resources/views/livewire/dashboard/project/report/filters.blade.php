@php($dropdowns = $projectPresenter->reportFilterDropdowns($options, [
    'scheme' => $reportSchemeFilter,
    'department' => $reportDepartmentFilter,
    'assignee' => $reportAssigneeFilter,
    'priority' => $reportPriorityFilter,
]))
<div class="flex flex-wrap items-center max-md:justify-center gap-2">
    <div class="w-full md:w-auto md:flex-1 md:min-w-[200px]">
        <x-ui.forms.search name="reportSearch" model="reportSearch" placeholder="جست‌وجو در عنوان و توضیحات…" class="!h-10 !leading-[40px]"/>
    </div>

    <x-ui.buttons.form :variant="$reportStatusFilter === '' ? 'primary' : 'tonal'" size="icon" icon="select_all" title="همه" aria-label="همه"
            wire:click="setReportStatusFilter('')" aria-pressed="{{ $reportStatusFilter === '' ? 'true' : 'false' }}"/>

    @foreach($dropdowns as $dd)
        <x-ui.forms.filter-dropdown wire:key="report-filter-{{ $dd['field'] }}" :icon="$dd['icon']" :label="$dd['label']" :heading="$dd['allLabel']" :active="$dd['active']"
                :clear="$dd['clear']" :options="$dd['options']"/>
    @endforeach

    <x-ui.buttons.form variant="tonal" size="icon" icon="assignment_turned_in" title="گزارش کارکرد من" aria-label="گزارش کارکرد من"
            :href="route('tasksheet', ['project' => $activeProjectId])" wire:navigate/>
</div>

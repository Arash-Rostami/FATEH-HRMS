@php($thClass = $presenter::TABLE_TH_CLASS)
@php($tdClass = $presenter::TABLE_TD_CLASS)

<x-ui.table cardClass="relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
    <x-slot:head>
        <tr>
            <th scope="col" class="{{ $thClass }} first:rounded-tr-2xl">عنوان</th>
            <th scope="col" class="{{ $thClass }} !text-center">اولویت</th>
            <th scope="col" class="{{ $thClass }} !text-center">وضعیت</th>
            <th scope="col" class="{{ $thClass }} !text-center">مهلت</th>
            <th scope="col" class="{{ $thClass }} !text-center hidden md:table-cell print:table-cell">تاریخ انجام</th>
            <th scope="col" class="{{ $thClass }} !text-center hidden md:table-cell print:table-cell">مدت انجام</th>
            <th scope="col" class="{{ $thClass }} !text-center hidden md:table-cell print:table-cell last:rounded-tl-2xl">به‌موقع</th>
        </tr>
    </x-slot:head>
    @forelse($tasks as $task)
        @php($priorityChip = $taskBoardPresenter->priorityChip($task['priority']))
        @php($statusState = $taskBoardPresenter->columnState($task['status']))
        <tr wire:key="tasksheet-task-{{ $task['task_id'] }}" class="hover:bg-[var(--md-sys-color-surface-container-low)] transition-colors">
            <td class="{{ $tdClass }}">
                @if(!empty($task['masked']))
                    <span dir="auto" class="font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $task['title'] }}</span>
                @else
                    <a href="{{ route('tasks', ['open' => $task['task_id']]) }}" wire:navigate dir="auto" class="font-medium text-[var(--md-sys-color-on-surface)] hover:text-[var(--md-sys-color-primary)] hover:underline transition-colors">
                        {{ superClean($task['title']) }}
                    </a>
                @endif
                @if(!empty($task['trashed']))
                    <x-ui.badge variant="danger" compact class="ms-1">حذف‌شده</x-ui.badge>
                @endif
            </td>
            <td class="{{ $tdClass }} !text-center">
                @if($priorityChip)
                    <span class="inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $priorityChip['class'] }}">{{ $priorityChip['label'] }}</span>
                @else
                    —
                @endif
            </td>
            <td class="{{ $tdClass }} !text-center">
                <x-ui.decor.status-pill :state="$statusState"/>
            </td>
            <td class="{{ $tdClass }} !text-center whitespace-nowrap">
                {{ $task['deadline'] ? toJalali($task['deadline'], 'j F Y') : '—' }}
            </td>
            <td class="{{ $tdClass }} !text-center whitespace-nowrap hidden md:table-cell print:table-cell">
                {{ $task['completed_at'] ? toJalali($task['completed_at'], 'j F Y') : '—' }}
            </td>
            <td class="{{ $tdClass }} !text-center whitespace-nowrap hidden md:table-cell print:table-cell">
                {{ $task['cycle_time_days'] !== null ? convertToPersian(number_format($task['cycle_time_days'], 1)) . ' روز' : '—' }}
            </td>
            <td class="{{ $tdClass }} !text-center hidden md:table-cell print:table-cell">
                @if($task['on_time'] === true)
                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-tertiary)]" title="به‌موقع">check_circle</span>
                @elseif($task['on_time'] === false)
                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-error)]" title="با تأخیر">cancel</span>
                @else
                    —
                @endif
            </td>
        </tr>
    @empty
        <tr wire:key="tasksheet-tasks-empty">
            <td colspan="7" class="py-8">
                <x-ui.empty icon="checklist" title="کاری برای نمایش در این گزارش نیست" variant="filtered"/>
            </td>
        </tr>
    @endforelse
</x-ui.table>

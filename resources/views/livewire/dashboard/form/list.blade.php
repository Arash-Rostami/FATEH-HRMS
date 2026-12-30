@use('App\Enums\FormSubmissionStatus')
@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')
@php($reports = in_array($tab, ['mine', 'waiting'], true))

<x-ui.list-panel :title="match($tab) { 'mine' => 'فهرست گزارش‌های من', 'waiting' => 'فهرست در انتظار من', default => 'فهرست فرم‌ها' }"
                 :count="$count" search-placeholder="جستجو با عنوان فرم…" scroll-id="formsList">
    @forelse($rows->take($perPage) as $row)
        @php($title = $reports ? $row->revision->title : $row->title)
        <div wire:key="form-{{ $tab }}-{{ $row->id }}" @if($reports) data-rf="form-{{ $row->id }}" @endif class="group">
            <x-ui.row-card :title="$title"
                           :selected="$reports ? $submissionId === $row->id || ($row->status === FormSubmissionStatus::Draft && $formId === (int) $row->form_id) : $formId === $row->id"
                           :needs-action="$tab === 'waiting' || ($reports && $row->status === FormSubmissionStatus::Returned)"
                           badge-key="form-action-badge"
                           wire:click="{{ $reports ? 'openSubmission' : 'openForm' }}({{ $row->id }})"
                           x-on:keydown.enter.self.prevent="$el.click()"
                           x-on:keydown.space.self.prevent="$el.click()">
                @if($reports)
                    <x-slot:head>
                        <span class="ms-auto">
                            <x-ui.decor.status-pill :color="FormPresenter::statusColor($row->status)" :title="$row->status->getLabel()"/>
                        </span>
                    </x-slot:head>
                    <x-slot:meta>
                        <span class="flex items-center gap-1 min-w-0">
                            <span class="material-symbols-rounded text-sm">person</span>
                            <span class="truncate">{{ $tab === 'waiting' ? $row->user?->name ?? FormPresenter::DEPARTED : auth()->user()->name }}</span>
                        </span>
                    </x-slot:meta>
                    <x-slot:footer>
                        <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ toJalali($row->report_date ?? $row->updated_at, 'j F Y') }}</span>
                    </x-slot:footer>
                @elseif($row->closes_at)
                    <x-slot:footer>
                        <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">مهلت تا {{ toJalali($row->closes_at, 'j F Y') }}</span>
                    </x-slot:footer>
                @endif
            </x-ui.row-card>
        </div>
    @empty
        <div wire:key="form-list-empty-{{ $tab }}" class="contents">
            <x-ui.empty icon="inbox" variant="list" :title="$search !== '' ? 'موردی یافت نشد' : match($tab) { 'mine' => 'هنوز گزارشی ندارید', 'waiting' => 'گزارشی در انتظار شما نیست', default => 'فرمی برای تکمیل وجود ندارد' }"/>
        </div>
    @endforelse

    <div wire:loading.flex wire:target="switchTab" class="justify-center p-4">
        <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
    </div>

    <x-slot:footer>
        @if($rows->count() > $perPage)
            <div wire:key="form-more" class="contents">
                @if($perPage < 100 || $tab === 'waiting')
                    <x-ui.buttons.load-more page wire:key="form-load-more" action="loadMore"/>
                @else
                    <p wire:key="form-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">فقط {{ convertToPersian($perPage) }} مورد تازه‌تر نمایش داده می‌شود</p>
                @endif
            </div>
        @endif
    </x-slot:footer>
</x-ui.list-panel>

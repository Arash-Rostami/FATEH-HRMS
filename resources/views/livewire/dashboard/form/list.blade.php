@use('App\Enums\FormSubmissionStatus')
@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')
@php($reports = in_array($tab, ['mine', 'waiting'], true))
@php($rows = match($tab) { 'mine' => $this->submissions, 'waiting' => $this->waiting, default => $this->forms })

<x-ui.forms.card class="!p-3 flex flex-col gap-2">
    @forelse($rows->take($perPage) as $row)
        <div wire:key="form-{{ $tab }}-{{ $row->id }}" @if($reports) data-rf="form-{{ $row->id }}" @endif>
            <div role="button" tabindex="0"
                 wire:click="{{ $reports ? 'openSubmission' : 'openForm' }}({{ $row->id }})"
                 x-on:keydown.enter.self.prevent="$el.click()"
                 x-on:keydown.space.self.prevent="$el.click()"
                 class="group relative overflow-hidden rounded-xl p-4 cursor-pointer bg-[var(--md-sys-color-surface-container-highest)]">
                @if($reports)
                    <div wire:key="form-row-report" class="contents">
                        <x-ui.card-bar :active="$submissionId === $row->id || ($row->status === FormSubmissionStatus::Draft && $formId === (int) $row->form_id)"/>
                        <div class="flex items-start justify-between gap-2">
                            <h3 title="{{ $row->revision->title }}" class="min-w-0 truncate text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $row->revision->title }}</h3>
                            <x-ui.decor.status-pill :color="FormPresenter::statusColor($row->status)" :title="$row->status->getLabel()"/>
                        </div>
                        <p class="mt-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ toJalali($row->report_date ?? $row->updated_at, 'j F Y') }}{{ $tab === 'waiting' ? ' · ' . ($row->user?->name ?? FormPresenter::DEPARTED) : '' }}</p>
                    </div>
                @else
                    <div wire:key="form-row-form" class="contents">
                        <x-ui.card-bar :active="$formId === $row->id"/>
                        <h3 title="{{ $row->title }}" class="truncate text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $row->title }}</h3>
                        @if($row->closes_at)
                            <p wire:key="form-row-closes" class="mt-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">مهلت تا {{ toJalali($row->closes_at, 'j F Y') }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div wire:key="form-list-empty-{{ $tab }}" class="contents">
            <x-ui.empty icon="inbox" :title="match($tab) { 'mine' => 'هنوز گزارشی ندارید', 'waiting' => 'گزارشی در انتظار شما نیست', default => 'فرمی برای تکمیل وجود ندارد' }"/>
        </div>
    @endforelse

    <div wire:loading.flex wire:target="switchTab" class="justify-center p-4">
        <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
    </div>

    @if($rows->count() > $perPage)
        <div wire:key="form-more" class="contents">
            @if($perPage < 100)
                <x-ui.buttons.load-more page wire:key="form-load-more" action="loadMore"/>
            @else
                <p wire:key="form-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">فقط {{ convertToPersian($perPage) }} مورد {{ $tab === 'waiting' ? 'قدیمی‌تر' : 'تازه‌تر' }} نمایش داده می‌شود</p>
            @endif
        </div>
    @endif
</x-ui.forms.card>

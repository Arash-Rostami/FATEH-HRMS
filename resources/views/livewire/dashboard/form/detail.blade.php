@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')

<div dir="rtl">
    <x-ui.forms.card class="max-md:!p-4">
        @if(!$this->submission)
            <div wire:key="form-detail-gone" class="contents">
                <x-ui.empty icon="search_off" title="این گزارش در دسترس نیست"/>
            </div>
        @else
            <div wire:key="form-detail-body" class="contents">
                <x-ui.title icon="assignment" :title="$this->submission->form->title"/>

                <div class="flex flex-wrap items-center gap-2 -mt-4 mb-6 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                    <x-ui.decor.status-pill :color="FormPresenter::statusColor($this->submission->status)" :title="$this->submission->status->getLabel()"/>
                    <span>{{ toJalali($this->submission->report_date ?? $this->submission->submitted_at, 'j F Y') }}</span>
                </div>

                @include('livewire.dashboard.form.answers', ['items' => $items])
            </div>
        @endif
    </x-ui.forms.card>
</div>

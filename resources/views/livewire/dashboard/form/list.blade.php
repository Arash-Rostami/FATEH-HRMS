@use('App\Enums\FormStatus')
@use('App\Enums\FormSubmissionStatus')
@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')
@php($reports = in_array($tab, ['mine', 'waiting'], true))

<x-ui.list-panel :title="match($tab) { 'mine' => 'فهرست گزارش‌های من', 'waiting' => 'فهرست در انتظار اقدام من', default => 'فهرست فرم‌ها' }"
                 :count="$count" search-placeholder="جستجو با عنوان فرم…" scroll-id="formsList">
    <x-slot:tools>
        <x-ui.buttons.toggle wire:click="switchTab('{{ $tab === 'waiting' ? 'forms' : 'waiting' }}')" :checked="$tab === 'waiting'"
                             title="در انتظار اقدام من" name="form-waiting-only" class="h-10 w-full justify-between md:order-2"/>
    </x-slot:tools>

    @forelse($rows->take($perPage) as $row)
        @php($title = $reports ? $row->revision->title : $row->title)
        @php($open = !$preview && ($reports ? ($formId && $submissionId === $row->id) || (!$submissionId && $row->status === FormSubmissionStatus::Draft && $formId === (int) $row->form_id) : !$submissionId && $formId === $row->id))
        <div wire:key="form-{{ $tab }}-{{ $row->id }}" @if($reports) data-rf="form-{{ $row->id }}" @endif class="group">
            <x-ui.row-card :title="$title"
                           :selected="!$preview && ($reports ? $submissionId === $row->id || ($row->status === FormSubmissionStatus::Draft && $formId === (int) $row->form_id) : $formId === $row->id)"
                           :needs-action="$tab === 'waiting' || ($reports ? $row->status === FormSubmissionStatus::Returned : !$row->draft_edited_at && !$row->last_sent_at)"
                           badge-key="form-action-badge"
                           :data-form-leave="!$open"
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
                @else
                    @php($card = FormPresenter::card($row, $this->approverNames))
                    <x-slot:head>
                        <span class="min-w-0 truncate text-[11px] font-mono text-[var(--md-sys-color-on-surface-variant)] dir-ltr">{{ $card['serial'] }}</span>
                        <span wire:key="{{ $card['key'] }}" class="ms-auto shrink-0">
                            <x-ui.decor.status-pill :color="$card['color']" :title="$card['label']"/>
                        </span>
                    </x-slot:head>
                    <x-slot:meta>
                        <span class="flex items-center gap-1 min-w-0" title="{{ $card['approvers'] }}">
                            <span class="material-symbols-rounded text-sm">how_to_reg</span>
                            <span class="truncate">{{ $card['approver'] }}</span>
                            @if($card['others'])
                                <x-ui.badge wire:key="form-row-approvers" compact variant="info" class="shrink-0">{{ $card['others'] }}</x-ui.badge>
                            @endif
                        </span>
                        @if($card['late'])
                            <span wire:key="form-row-late" class="flex items-center gap-1 min-w-0">
                                <span class="material-symbols-rounded text-sm">schedule</span>
                                <span class="truncate">{{ $card['late'] }}</span>
                            </span>
                        @endif
                    </x-slot:meta>
                    <x-slot:footer>
                        <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                            <span class="whitespace-nowrap">{{ $card['date'] }}</span>
                            @if($card['closes'])
                                <span wire:key="form-row-closes" class="whitespace-nowrap">{{ $card['closes'] }}</span>
                            @endif
                        </span>
                        <x-ui.buttons.copy :text="route('forms', ['form' => $row->id])" message="لینک فرم کپی شد. آن را برای مخاطبان فرم بفرستید." title="کپی لینک فرم" aria-label="کپی لینک فرم" data-form-stay data-tool-hide @click.stop="" class="shrink-0 !w-6 !h-6 !p-0 [&>span]:!text-[14px] [&>span]:scale-75"/>
                    </x-slot:footer>
                @endif
            </x-ui.row-card>
        </div>
    @empty
        @if($publishing->isEmpty())
            <div wire:key="form-list-empty-{{ $tab }}" class="contents">
                <x-ui.empty icon="inbox" variant="list" :title="$search !== '' ? 'موردی یافت نشد' : match($tab) { 'mine' => 'هنوز گزارشی ندارید', 'waiting' => 'موردی در انتظار شما نیست', default => 'فرمی برای تکمیل وجود ندارد' }"/>
            </div>
        @endif
    @endforelse

    @if($publishing->isNotEmpty())
        <div wire:key="form-publishing" class="space-y-2">
            <p class="px-1 pt-2 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">منتظر تأیید انتشار</p>
            @foreach($publishing as $row)
                @php($open = $preview && $formId === $row->id)
                <div wire:key="form-publishing-{{ $row->id }}" class="group">
                    <x-ui.row-card :title="$row->title" :selected="$open" :needs-action="true" badge-key="form-action-badge" :data-form-leave="!$open"
                                   wire:click="openPreview({{ $row->id }})"
                                   x-on:keydown.enter.self.prevent="$el.click()"
                                   x-on:keydown.space.self.prevent="$el.click()">
                        <x-slot:head>
                            <span class="ms-auto">
                                <x-ui.decor.status-pill color="tertiary" :title="FormStatus::Waiting->getLabel()"/>
                            </span>
                        </x-slot:head>
                        <x-slot:meta>
                            <span class="flex items-center gap-1 min-w-0">
                                <span class="material-symbols-rounded text-sm">person</span>
                                <span class="truncate">{{ $this->approverNames->get($row->awaiting['by'], FormPresenter::DEPARTED) }}</span>
                            </span>
                        </x-slot:meta>
                        <x-slot:footer>
                            <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ toJalali($row->awaiting['at'], 'j F Y') }}</span>
                        </x-slot:footer>
                    </x-ui.row-card>
                </div>
            @endforeach
        </div>
    @endif

    <div wire:loading.flex wire:target="switchTab" class="justify-center p-4">
        <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
    </div>

    <x-slot:footer>
        @if($rows->count() > $perPage)
            <div wire:key="form-more" class="contents">
                @if($perPage < 100 || $tab === 'waiting')
                    <x-ui.buttons.load-more page wire:key="form-load-more" action="loadMore" wrapper-class="!py-2"/>
                @else
                    <p wire:key="form-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">فقط {{ convertToPersian($perPage) }} مورد تازه‌تر نمایش داده می‌شود</p>
                @endif
            </div>
        @endif
    </x-slot:footer>
</x-ui.list-panel>

@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')

<div dir="rtl"
     x-on:confirmation-confirmed.window="if ($event.detail.params === {{ $submissionId }}) { {{ confirmDialogListener(['approve' => false, 'sendBack' => false, 'cancelReport' => false]) }} }">
    <x-ui.forms.card class="max-md:!p-4">
        @if(!$this->submission)
            <div wire:key="form-detail-gone" class="contents">
                <x-ui.empty icon="search_off" title="این گزارش در دسترس نیست"/>
            </div>
        @else
            <div wire:key="form-detail-body" class="contents">
                <x-ui.title icon="assignment" :title="$this->submission->revision->title"/>

                <div class="flex flex-wrap items-center gap-2 -mt-4 mb-6 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                    <x-ui.decor.status-pill :color="FormPresenter::statusColor($this->submission->status)" :title="$this->submission->status->getLabel()"/>
                    <span>{{ toJalali($this->submission->report_date ?? $this->submission->submitted_at, 'j F Y') }}</span>
                </div>

                @if($notice)
                    <div wire:key="form-detail-notice" class="mb-4">
                        @include('livewire.dashboard.form.notice')
                    </div>
                @endif

                @include('livewire.dashboard.form.answers', ['items' => $items])

                @include('livewire.dashboard.form.history')

                @if($canReturn || $canReopen || $canCancel)
                    <div wire:key="form-detail-reason" class="mt-6">
                        <x-ui.forms.textarea name="reason" label="دلیل (برای برگشت، باز کردن دوباره یا لغو)" wire:model="reason" maxlength="1000" mark/>
                    </div>
                @endif

                @if($canApprove || $canReturn || $canReopen || $canCancel)
                    <div wire:key="form-detail-actions" class="flex flex-wrap items-center justify-end gap-2 mt-6">
                        @if($canCancel)
                            <div wire:key="form-detail-cancel" class="contents">
                                <x-ui.buttons.form variant="danger" icon="block" loading="cancelReport"
                                                   x-on:click="{{ confirmDialog('cancelReport', 'لغو گزارش', 'لغو گزارش قابل بازگشت نیست. مطمئن هستید؟', $submissionId, 'dispatch', 'danger') }}">لغو گزارش</x-ui.buttons.form>
                            </div>
                        @endif
                        @if($canReturn || $canReopen)
                            <div wire:key="form-detail-return" class="contents">
                                <x-ui.buttons.form variant="tonal" icon="undo" loading="sendBack"
                                                   x-on:click="{{ confirmDialog('sendBack', $canReopen ? 'باز کردن دوبارهٔ گزارش' : 'برگشت گزارش برای اصلاح', 'گزارش برای اصلاح به ثبت‌کننده برمی‌گردد. مطمئن هستید؟', $submissionId, 'dispatch', 'danger') }}">{{ $canReopen ? 'باز کردن دوباره' : 'برگشت برای اصلاح' }}</x-ui.buttons.form>
                            </div>
                        @endif
                        @if($canApprove)
                            <div wire:key="form-detail-approve" class="contents">
                                <x-ui.buttons.form icon="task_alt" loading="approve"
                                                   x-on:click="{{ confirmDialog('approve', 'تأیید گزارش', 'این گزارش را تأیید می‌کنید؟' . ($vacantNames ? ' به‌جای این افراد نیز تأیید ثبت می‌شود: ' . $vacantNames : ''), $submissionId) }}">تأیید</x-ui.buttons.form>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @error('form')
        <p wire:key="form-detail-error" id="form" tabindex="-1" class="flex items-center gap-1 mt-4 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>
            {{ $message }}
        </p>
        @enderror
    </x-ui.forms.card>
</div>

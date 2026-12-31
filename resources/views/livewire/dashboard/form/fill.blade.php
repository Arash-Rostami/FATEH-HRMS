<div dir="rtl"
     x-data="form"
     x-on:attach-busy.window="onBusy($event.detail.busy)"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['discard' => false, 'removeFile' => true, 'removeRow' => 'spread']) }}"
     x-on:form-saved="saved()"
     x-on:form-leave="{{ confirmDialog('formLeave', 'خروج بدون ذخیره', 'تغییرهای ذخیره‌نشده از بین می‌رود. خارج می‌شوید؟', null, 'dispatch', 'danger') }}">
    <x-ui.forms.card class="max-md:!p-4">
        @if($fields === null)
            <div wire:key="form-fill-closed" class="contents">
                <x-ui.empty icon="event_busy" title="این فرم اکنون برای ثبت باز نیست"/>
            </div>
        @else
            <div wire:key="form-fill-body" class="contents">
                <x-ui.title icon="edit_note" :title="$this->root->live->title"/>

                @if($moved)
                    <div wire:key="form-fill-moved" class="mb-4">
                        <x-ui.notice-card icon="update" class="!bg-[var(--md-sys-color-surface-container-highest)] !shadow-none">
                            <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">فرم تغییر کرده است. پیش از ثبت، پاسخ‌ها را دوباره بررسی کنید</p>
                        </x-ui.notice-card>
                    </div>
                @endif

                @if($notice)
                    <div wire:key="form-fill-returned" class="mb-4">
                        @include('livewire.dashboard.form.notice')
                    </div>
                @endif

                @if($steps)
                    <x-ui.stepper wire:key="form-fill-stepper" :steps="$steps" class="mb-6"/>
                @endif

                <div wire:key="form-fill-page-{{ $page }}" class="grid grid-cols-1 lg:grid-cols-2 gap-4 motion-reduce:animate-none {{ match($back) { true => 'animate-[slideRightFade_0.8s_cubic-bezier(0.33,1,0.68,1)_backwards]', false => 'animate-[slideLeftFade_0.8s_cubic-bezier(0.33,1,0.68,1)_backwards]', default => '' } }}">
                    @foreach($fields as $field)
                        @if(($visible[$field['key']] ?? false) && $pages[$field['key']] === $page && $field['type'] !== 'prefilled')
                            @include('livewire.dashboard.form.field', ['field' => $field, 'spot' => $field['key']])
                        @endif
                    @endforeach
                </div>

                @if($steps)
                    <div wire:key="form-fill-steps" class="flex items-center justify-between gap-2 mt-6">
                        <x-ui.buttons.form variant="tonal" icon="arrow_forward" loading="step" x-bind:disabled="uploading > 0 || $wire.step === 0"
                                           x-on:click="$root.scrollIntoView({ behavior: 'smooth' }); $wire.$set('step', $wire.step - 1)">قبلی</x-ui.buttons.form>
                        <x-ui.buttons.form variant="tonal" icon="arrow_back" loading="step" x-bind:disabled="uploading > 0 || $wire.step >= {{ count($steps) - 1 }}"
                                           x-on:click="$root.scrollIntoView({ behavior: 'smooth' }); $wire.$set('step', $wire.step + 1)">بعدی</x-ui.buttons.form>
                    </div>
                @endif

                @if($history)
                    <div wire:key="form-fill-history">
                        @include('livewire.dashboard.form.history')
                    </div>
                @endif
            </div>
        @endif

        @error('form')
        <p wire:key="form-fill-error" id="form" tabindex="-1" class="flex items-center gap-1 mt-4 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>
            {{ $message }}
        </p>
        @enderror

        <div class="flex flex-wrap items-center justify-end gap-2 mt-6">
            @if($draftId && !$returnedId)
                <div wire:key="form-fill-discard" class="contents">
                    <x-ui.buttons.form variant="tonal" icon="delete" loading="discard" x-bind:disabled="uploading > 0"
                                       x-on:click="{{ confirmDialog('discard', 'حذف پیش‌نویس', 'پیش‌نویس و فایل‌های آن حذف می‌شود. مطمئن هستید؟', null, 'dispatch', 'danger') }}">حذف پیش‌نویس</x-ui.buttons.form>
                </div>
            @endif
            @if($fields !== null)
                <div wire:key="form-fill-write" class="contents">
                    <x-ui.buttons.form variant="tonal" icon="draft" x-on:click="mark()" wire:click="save" loading="save" x-bind:disabled="uploading > 0">{{ $returnedId ? 'ذخیرهٔ تغییرات' : 'ذخیرهٔ پیش‌نویس' }}</x-ui.buttons.form>
                    @if(!$steps || $step === count($steps) - 1)
                        <x-ui.buttons.form wire:key="form-fill-submit" icon="task_alt" x-on:click="mark()" wire:click="submit" loading="submit" x-bind:disabled="uploading > 0">{{ $returnedId ? 'ثبت دوباره' : 'ثبت گزارش' }}</x-ui.buttons.form>
                    @endif
                </div>
            @endif
        </div>
    </x-ui.forms.card>
</div>

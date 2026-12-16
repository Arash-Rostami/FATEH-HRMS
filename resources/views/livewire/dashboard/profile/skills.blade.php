<div class="space-y-6" dir="rtl">
    <div class="bg-[var(--md-sys-color-surface)] rounded-2xl p-4 md:p-6 shadow-sm">
        <h3 class="text-[var(--md-sys-color-on-surface-variant)] mb-6 leading-relaxed">
            مهارت خود را از فهرست انتخاب کنید. اگر در فهرست نیست، نام آن را برای بررسی پیشنهاد دهید. پس از تأیید، مهارت‌های عمومی شما در فهرست همکاران دیده می‌شوند.
        </h3>

        <form wire:submit.prevent="requestSkill" class="grid grid-cols-1 md:grid-cols-2 gap-5" dir="rtl">
            <x-ui.forms.select
                label="انتخاب از فهرست مهارت‌ها"
                name="form.skillId"
                wire:model="form.skillId"
                icon="workspace_premium"
                :searchable="true"
                :options="$this->catalog"
            />

            <x-ui.forms.input
                wire:model="form.proposedName"
                name="form.proposedName"
                label="یا پیشنهاد مهارت جدید"
                icon="add_circle"
            />

            <div class="md:col-span-2 flex justify-end">
                <x-ui.buttons.form type="submit" variant="tonal" loading="requestSkill" loading-text="در حال ثبت..." icon="task_alt">
                    ثبت درخواست
                </x-ui.buttons.form>
            </div>
        </form>
    </div>

    <div class="bg-[var(--md-sys-color-surface)] rounded-2xl p-4 md:p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-[var(--md-sys-color-on-surface)]">مهارت‌های من</h3>
            <x-ui.buttons.form variant="ghost" size="sm-icon" icon="help" @click="$dispatch('open-modal', { name: 'profile-skill-legend' })" title="راهنمای نشان‌های سطح مهارت" aria-label="راهنمای نشان‌های سطح مهارت"/>
        </div>

        <x-ui.modals.dialog name="profile-skill-legend" title="راهنمای نشان‌های سطح مهارت">
            @include('livewire.dashboard.tab.status.legend', ['showFilterHint' => false])
        </x-ui.modals.dialog>

        <div class="space-y-3">
        @forelse($this->ownSkills as $skillUser)
            @if($skillUser->status->value === 'approved')
                <div wire:key="profile-skill-{{ $skillUser->id }}-approved" class="flex items-center justify-between gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] max-md:flex-col max-md:items-stretch max-md:gap-0">
                    <div class="min-w-0 grow">
                        @include('livewire.dashboard.profile.skill-row', [
                            'skillUser' => $skillUser,
                            'owner' => Auth::user(),
                            'viewer' => Auth::user(),
                            'skillUserPresenter' => $skillUserPresenter,
                            'skillPresenter' => $skillPresenter,
                        ])
                    </div>

                    <div class="flex items-center gap-2 shrink-0 ps-3 pe-3 max-md:pb-3 max-md:justify-end">
                        <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] whitespace-nowrap">{{ $skillUserPresenter->privacyLabel($skillUser) }}</span>
                        <x-ui.buttons.form variant="ghost" size="sm-icon" icon="update" wire:click="openMarkUsed({{ $skillUser->id }})" loading="openMarkUsed({{ $skillUser->id }})" title="استفاده اخیر" aria-label="استفاده اخیر"/>
                        <x-ui.buttons.form variant="ghost" size="sm-icon" :icon="$skillUser->is_private ? 'visibility_off' : 'visibility'" wire:click="togglePrivacy({{ $skillUser->id }})" loading="togglePrivacy({{ $skillUser->id }})" title="نمایش عمومی/خصوصی" aria-label="نمایش عمومی/خصوصی"/>
                        <x-ui.buttons.form variant="{{ $skillUser->is_mentoring ? 'tonal' : 'ghost' }}" size="sm-icon" icon="school" wire:click="toggleMentoring({{ $skillUser->id }})" loading="toggleMentoring({{ $skillUser->id }})" title="آمادگی راهنمایی" aria-label="آمادگی راهنمایی"/>
                    </div>
                </div>
            @else
                <div wire:key="profile-skill-{{ $skillUser->id }}-other" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3 space-y-1.5">
                    <p class="font-bold text-[var(--md-sys-color-on-surface)] truncate">
                        {{ $skillPresenter->displayLabel($skillUser->skill) }}
                    </p>
                    <p class="text-xs text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1.5 flex-wrap">
                        @if($skillUser->status->value === 'pending')
                            <x-ui.badge variant="warning" class="gap-1.5 font-bold">
                                <span class="material-symbols-rounded text-[13px]">hourglass_top</span>
                                {{ $skillUser->status->label() }}
                            </x-ui.badge>
                        @else
                            <x-ui.badge variant="danger" class="gap-1.5 font-bold">
                                <span class="material-symbols-rounded text-[13px]">cancel</span>
                                {{ $skillUser->status->label() }}
                            </x-ui.badge>
                            @if($skillUser->rejected_reason) <span>· {{ $skillUser->rejected_reason }}</span> @endif
                            <span>·</span>
                            <x-ui.buttons.form variant="ghost" size="sm" wire:click="reRequest({{ $skillUser->id }})" loading="reRequest({{ $skillUser->id }})">درخواست مجدد</x-ui.buttons.form>
                        @endif
                    </p>
                </div>
            @endif
        @empty
            <div wire:key="skills-empty" class="contents">
                <x-ui.empty icon="workspace_premium" title="هنوز مهارتی ثبت نکرده‌اید" variant="list" />
            </div>
        @endforelse
        </div>
    </div>

    <x-ui.modals.action
        wire:model="markUsedOpen"
        wire:key="profile-skill-mark-used-modal"
        content-class="modal-docked"
        title="ثبت استفاده اخیر از مهارت"
        action="markUsed"
        confirm-text="ثبت"
    >
        <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 flex flex-col gap-4" dir="rtl">
            <x-ui.forms.textarea
                wire:model="markUsedContext"
                name="markUsedContext"
                label="این مهارت را کجا به کار بردید؟ (اختیاری)"
                rows="3"
                icon="edit_note"
                maxlength="255"
            />
        </div>
    </x-ui.modals.action>
</div>

<div class="space-y-4 suggestion-form-enter animate-fade-page"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['submitDecision' => false, 'markComplete' => false, 'submitFeedback' => false]) }}">
    @php($stage = $p->stageConfig())

    {{-- ══ HEADER ══ --}}
    <x-ui.forms.card class="!p-0">
        <div class="h-1 {{ 'bg-[var(--md-sys-color-' . $stage['bg'] . ')]' }}"></div>

        <div class="p-5 md:p-6">
            <div class="text-sm pb-2">
                شناسه:
                <span class="font-mono" dir="ltr">
                    {{ $p->serial() }}
                </span>
            </div>

            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm
                            {{ 'bg-[var(--md-sys-color-' . $stage['bg'] . ')]' }}
                            {{ 'text-[var(--md-sys-color-' . $stage['on'] . ')]' }}">
                    <span class="material-symbols-rounded text-2xl font-fill">
                        {{ $stage['icon'] }}
                    </span>
                </div>

                <div class="flex-1 min-w-0">
                    <h2 class="text-xl font-bold leading-snug text-[var(--md-sys-color-on-surface)]">
                        {{ $p->suggestion()->title }}
                    </h2>

                    <p class="leading-snug text-[var(--md-sys-color-on-surface)] text-sm py-2">
                        <span class="material-symbols-rounded relative top-2">person</span>
                        ثبت‌کننده: {{ $p->suggestion()->user->name ?? '-' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                        <x-ui.decor.status-pill title="{{ $stage['badge_icon'] }} {{ $stage['label'] }}" :color="$stage['color']"/>

                        @php($pr = $p->priorityConfig())
                        <span
                            title="اولویت"
                            class="cursor-help px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap flex items-center gap-1
                                   {{ 'bg-[var(--md-sys-color-' . $pr[0] . ')]' }}
                                   {{ 'text-[var(--md-sys-color-' . $pr[1] . ')]' }}">
                            <span class="material-symbols-rounded !text-xs">
                                {{ $pr[2] }}
                            </span>
                            {{ $pr[3] }}
                        </span>

                        @if($p->isSelfFill())
                            <x-ui.badge wire:key="suggestion-selffill-chip" compact variant="secondary" class="gap-1">
                                <span class="material-symbols-rounded !text-xs">edit_note</span>
                                ثبت نظر توسط پیشنهاددهنده
                            </x-ui.badge>
                        @endif
                    </div>
                </div>

                @if($p->attachmentUrl())
                    @if($p->attachmentIsImage())
                        <a wire:key="suggestion-attachment-image-link" href="{{ $p->attachmentUrl() }}" data-fancybox="suggestion-attachment" data-caption="پیوست"
                           class="shrink-0 block w-16 h-16 rounded-xl overflow-hidden hover:brightness-90 transition-all">
                            <img src="{{ $p->attachmentUrl() }}" alt="پیوست" loading="lazy" class="w-full h-full object-cover">
                        </a>
                    @else
                        <a
                            wire:key="suggestion-attachment-file-link"
                            href="{{ $p->attachmentUrl() }}"
                            target="_blank"
                            class="shrink-0 flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-bold transition hover:brightness-95
                                   bg-[var(--md-sys-color-primary-container)]
                                   text-[var(--md-sys-color-on-primary-container)]">
                            <span class="material-symbols-rounded text-sm">attach_file</span>
                            پیوست
                        </a>
                    @endif
                @endif
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-3 gap-2 mt-5 pt-4
                        border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)]">
                @foreach($p->stats() as $stat)
                    <div class="text-center py-2 rounded-xl md:flex md:items-center md:justify-center md:gap-2
                                bg-[var(--md-sys-color-surface-container-highest)]">
                        <span class="material-symbols-rounded text-base font-fill block mb-0.5 md:mb-0 {{ $stat['color'] }}">
                            {{ $stat['icon'] }}
                        </span>
                        <div class="text-xl font-bold {{ $stat['color'] }}">
                            {{ convertToPersian($stat['count']) }}
                        </div>
                        <div class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">
                            {{ $stat['label'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    <div class="p-5 md:p-6 pt-0 space-y-10">
        {{-- DESCRIPTION --}}
        <div class="space-y-5">

            <div>
                <p class="text-sm font-bold mb-2 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                    <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">description</span>
                    شرح
                </p>
                <p class="text-sm leading-relaxed text-justify whitespace-pre-wrap text-[var(--md-sys-color-on-surface-variant)] rich-colors">
                    {!! $p->descriptionHtml() !!}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                {{-- PURPOSE --}}
                <div>
                    <p class="text-sm font-bold mb-2 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                        <span class="material-symbols-rounded text-base text-[var(--md-sys-color-secondary)]">rocket_launch</span>
                        اهداف
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach((array)$p->suggestion()->purpose as $pv)
                            <x-ui.badge compact variant="secondary">{{ $p->purposeLabels()[$pv] ?? $pv }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>

                {{-- RULES --}}
                <div>
                    <p class="text-sm font-bold mb-2 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                        <span class="material-symbols-rounded text-base text-[var(--md-sys-color-tertiary)]">rule</span>
                        اصول سازمان
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach((array)$p->suggestion()->rule as $rv)
                            <x-ui.badge compact variant="tertiary">{{ $p->ruleLabels()[$rv] ?? $rv }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>
    {{-- ══ REVIEWS ══ --}}
    @if($p->suggestion()->reviews->isNotEmpty())
        <div wire:key="suggestion-reviews">
            <x-ui.title icon="rate_review" title="نظرها"/>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($p->reviewItems() as $item)
                    <div wire:key="suggestion-review-{{ $item['review']->id }}" class="rounded-xl p-4 space-y-3 relative overflow-hidden bg-[var(--md-sys-color-surface-container-highest)]">
                        @if($item['is_system_generated'])
                            <span wire:key="suggestion-review-watermark" class="pointer-events-none absolute -top-1 left-3 rotate-[-8deg] text-[30px] font-black tracking-wider opacity-[0.06] select-none text-[var(--md-sys-color-on-surface)]">خودکار</span>
                        @endif
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $item['icon_bg_class'] }}">
                                <span class="material-symbols-rounded text-sm font-fill {{ $item['icon_text_class'] }}">
                                    {{ $item['style'][2] }}
                                </span>
                                </div>
                                <span class="text-sm font-bold truncate text-[var(--md-sys-color-on-surface)]"
                                      title="{{ $item['tooltip'] ?? '' }}">
                                {{ $item['label'] }}
                            </span>
                                @if($item['is_action'])
                                    <span wire:key="suggestion-review-action-icon" class="material-symbols-rounded text-xs shrink-0 text-[var(--md-sys-color-secondary)]" title="ارجاع برای اقدام">
                                    forward_to_inbox
                                </span>
                                @endif
                                @if($item['is_system_generated'])
                                    <x-ui.badge wire:key="suggestion-review-auto-chip" compact variant="tertiary" class="shrink-0 gap-0.5">
                                        <span class="material-symbols-rounded text-[10px]">smart_toy</span>
                                        ثبت خودکار
                                    </x-ui.badge>
                                @endif
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded-lg font-bold shrink-0 whitespace-nowrap {{ $item['badge_bg_class'] }} {{ $item['badge_text_class'] }}">
                            {{ $item['feedback_label'] }}
                        </span>
                        </div>

                        @if($item['review']->comments)
                            <p wire:key="suggestion-review-comments" class="text-xs leading-relaxed whitespace-pre-wrap text-[var(--md-sys-color-on-surface-variant)] px-1">
                                {{ $item['is_system_generated'] ? 'این واحد در مهلت بررسی پاسخ نداد؛ سامانه «بدون نظر قطعی» ثبت کرد. این نظر به معنی موافقت نیست.' : $item['review']->comments }}
                            </p>
                        @endif

                        @if($item['review']->actions)
                            <div wire:key="suggestion-review-actions" class="mt-3 rounded-xl overflow-hidden bg-[var(--md-sys-color-primary-container)]">
                                <div class="flex items-center gap-2 px-2 py-2 bg-[var(--md-sys-color-primary)]/10">
                                    <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">assignment</span>
                                    <span class="text-[11px] font-semibold tracking-wider text-[var(--md-sys-color-on-primary-container)]">کارهای لازم برای اجرا:</span>
                                    @if($item['review']->referral)
                                        <div wire:key="suggestion-review-referral" class="flex flex-wrap gap-1 mr-auto cursor-help" title="واحدهای مسئول اجرا">
                                            @foreach($item['referral_labels'] as $rl)
                                                <span class="inline-flex items-center text-[10px] font-medium px-2 py-0.5 rounded-lg whitespace-nowrap
                                                         bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]"
                                                      title="{{ $rl['tooltip'] }}">
                                                {{ $rl['label'] }}
                                            </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <p class="px-3 py-2.5 text-xs leading-6 whitespace-pre-wrap text-[var(--md-sys-color-on-primary-container)]/85">
                                    {{ $item['review']->actions }}
                                </p>
                            </div>
                        @endif

                        <div class="flex items-center justify-between pt-2 border-t border-[var(--md-sys-color-outline-variant)]/40">
                        <span class="text-[10px] flex items-center gap-1 text-[var(--md-sys-color-on-surface-variant)]">
                            <span class="material-symbols-rounded text-xs">schedule</span>
                            {{ toJalali($item['review']->created_at, 'j F Y') }}
                        </span>
                            @if($item['is_action'])
                                <x-ui.badge wire:key="suggestion-review-action-badge" compact variant="info" class="gap-1">
                                    <span class="material-symbols-rounded text-xs">forward_to_inbox</span>
                                    ارجاع
                                </x-ui.badge>
                                @if($item['review']->complete)
                                    <span wire:key="suggestion-review-complete" class="material-symbols-rounded text-base text-[var(--md-sys-color-tertiary)]" title="کار واحد انجام شده است">task_alt</span>
                                @else
                                    <span wire:key="suggestion-review-pending" class="material-symbols-rounded text-base text-[var(--md-sys-color-on-surface-variant)]" title="در انتظار">hourglass_empty</span>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══ DETAILS SECTION ══ --}}
    <x-ui.tools-panel wire:key="suggestion-details-panel" icon="manage_search" title="روند و اطلاعات تکمیلی" hint="مراحل بررسی، مهلت و واحدهای مرتبط" hintShort="مراحل، مهلت و واحدها">
    <div class="space-y-10 pt-2">
    {{-- ══ WORKFLOW ══ --}}
    <div>

        <x-ui.title icon="account_tree" title="روند بررسی پیشنهاد"/>

        <div class="relative">
            <div class="absolute right-5 top-5 bottom-5 w-[2px]
                        bg-[var(--md-sys-color-outline-variant)] z-0"></div>

            <div class="space-y-4 relative z-10">
                @foreach($p->workflowItems() as $item)
                    <div class="relative flex items-start gap-4 group">

                        <div class="relative flex-shrink-0 w-10 h-10 z-10">
                            <div class="{{ $item['icon_classes'] }}">
                                <span class="material-symbols-rounded text-lg font-fill">
                                    {{ $item['display_icon'] }}
                                </span>
                            </div>
                        </div>

                        <div class="{{ $item['card_classes'] }}">
                            <div class="flex items-start justify-between gap-3 flex-wrap">
                                <div class="min-w-0">
                                    <span class="{{ $item['title_classes'] }}">
                                        {{ convertToPersian($item['step']) }}. {{ $item['title'] }}
                                    </span>
                                    <p class="text-xs mt-1 leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">
                                        {{ $item['description'] }}
                                    </p>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 text-[10px] px-2 py-0.5 rounded-lg font-semibold whitespace-nowrap {{ $item['badge_classes'] }}">
                                    <span class="material-symbols-rounded text-[14px]">
                                        {{ $item['display_icon'] }}
                                    </span>
                                    {{ $item['badge_label'] }}
                                </span>
                            </div>
                        </div>

                    </div>
                @endforeach
            </div>
        </div>
    </div>

        {{-- META --}}
        <div>

            <x-ui.title icon="info" title="اطلاعات تکمیلی"/>

            <div>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-2">

                    @foreach($p->infoRows() as $row)
                        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">

                            <div class="w-9 h-9 flex items-center justify-center rounded-xl
                                        bg-[var(--md-sys-color-primary)]/10
                                        text-[var(--md-sys-color-primary)]
                                        shrink-0">
                                <span class="material-symbols-rounded text-[18px]">
                                    {{ $row['icon'] }}
                                </span>
                            </div>

                            <dt class="flex-1 min-w-0 text-[13px] font-medium
                                       text-[var(--md-sys-color-on-surface-variant)] leading-5">
                                {{ $row['label'] }}
                            </dt>

                            <dd class="text-[13px] font-semibold
                                       text-[var(--md-sys-color-on-surface)]
                                       text-end max-w-[55%] leading-5">

                                @switch($row['type'])

                                    @case('bool')
                                        @if($row['value'] === 'بله')
                                            <x-ui.badge wire:key="suggestion-info-bool-yes" compact variant="info" class="gap-1.5">
                                                <span class="material-symbols-rounded text-[13px]">check_circle</span>
                                                {{ $row['value'] }}
                                            </x-ui.badge>
                                        @else
                                            <span wire:key="suggestion-info-bool-no" class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[10px] font-medium whitespace-nowrap text-[var(--md-sys-color-on-surface-variant)]">
                                                <span class="material-symbols-rounded text-[13px]">cancel</span>
                                                {{ $row['value'] }}
                                            </span>
                                        @endif
                                        @break

                                    @case('warning')
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap bg-[var(--md-sys-color-warning-container)] text-[var(--md-sys-color-on-warning-container)]">
                                            <span class="material-symbols-rounded text-[13px]">warning_amber</span>
                                            {{ str_replace('⚠', '', $row['value']) }}
                                        </span>
                                        @break

                                    @case('zero')
                                        <span class="text-[var(--md-sys-color-on-surface-variant)] italic">—</span>
                                        @break

                                    @default
                                        <span class="break-words">{{ $row['value'] }}</span>

                                @endswitch
                            </dd>
                        </div>
                    @endforeach

                </dl>
            </div>
        </div>

    {{-- ══ DEPARTMENTS STATUS ══ --}}
    @if(count($p->suggestion()->departments ?? []))
        <div wire:key="suggestion-departments">
            <x-ui.title icon="corporate_fare" title="واحدهای مرتبط"/>
            <div class="flex flex-wrap gap-2">
                @foreach($p->departmentStatuses() as $dept)
                    <div @class([
                    "flex items-center gap-2 px-3 py-2 rounded-xl max-w-full",
                    $dept['bg_class'] => true,
                ])>
                    <span class="material-symbols-rounded text-base font-fill shrink-0 {{ $dept['text_class'] }}">
                        {{ $dept['style'][2] }}
                    </span>
                        <span class="text-sm font-bold min-w-0 leading-snug text-[var(--md-sys-color-on-surface)]"
                              title="{{ $dept['tooltip'] ?? '' }}">
                        {{ $dept['name'] }}
                    </span>
                        @if($dept['is_action'])
                            <x-ui.badge wire:key="suggestion-dept-action-{{ $dept['dept'] }}" compact variant="info" class="gap-1 shrink-0">
                                <span class="material-symbols-rounded text-xs">forward_to_inbox</span>
                                ارجاع
                            </x-ui.badge>
                            @if($dept['is_complete'])
                                <span wire:key="suggestion-dept-complete-{{ $dept['dept'] }}" class="material-symbols-rounded text-base text-[var(--md-sys-color-tertiary)]" title="کار واحد انجام شده است">task_alt</span>
                            @elseif($dept['has_review'])
                                <span wire:key="suggestion-dept-pending-{{ $dept['dept'] }}" class="material-symbols-rounded text-base text-[var(--md-sys-color-on-surface-variant)]" title="در انتظار">hourglass_empty</span>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    </div>
    </x-ui.tools-panel>
    </div>
    </x-ui.forms.card>

    {{-- ══ MARK IMPLEMENTATION COMPLETE ══ --}}
    @if($this->canMarkComplete)
        <x-ui.forms.card wire:key="suggestion-complete-section">
            <x-ui.title icon="task_alt" title="تکمیل اقدام واحد"/>
            <p class="mt-3 text-sm leading-7 text-[var(--md-sys-color-on-surface-variant)]">
                پیشنهاد برای اجرا به واحد شما سپرده شده است. فقط پس از انجام کار خواسته‌شده، تکمیل را ثبت کنید. با ثبت همهٔ واحدهای مسئول، پیشنهاد «پایان‌یافته» می‌شود.
            </p>
            <div class="mt-4 flex justify-end">
                <x-ui.buttons.form type="button"
                        loading="markComplete"
                        x-on:click="{{ confirmDialog('markComplete', 'تکمیل اقدام', 'اقدام واحد شما به عنوان تکمیل‌شده ثبت شود؟') }}"
                        icon="task_alt">
                    ثبت تکمیل اقدام
                </x-ui.buttons.form>
            </div>
        </x-ui.forms.card>
    @endif

    {{-- ══ DEPT FEEDBACK ══ --}}
    @if($this->canGiveFeedback)
        <x-ui.forms.card wire:key="suggestion-feedback-section">

            <x-ui.title icon="add_comment" title="ثبت نظر"/>
            <p class="mt-3 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">نظر را از طرف واحد خود ثبت می‌کنید. دلیل موافقت یا مخالفت را بنویسید؛ «بدون نظر قطعی» به معنی تأیید پیشنهاد نیست.</p>

            <div class="mt-4 space-y-4">

                <x-ui.forms.radio label="نظر واحد" name="feedbackForm.feedback" wire:model="feedbackForm.feedback" :options="$p::feedbackOptions()" mark/>

                <x-ui.forms.textarea label="توضیح نظر واحد" name="feedbackForm.comment" :rows="4" wire:model="feedbackForm.comment" hint="در صورت مخالفت، نوشتن دلیل الزامی است" :maximizable="true"/>

                <x-ui.buttons.form icon="task_alt" loading="submitFeedback"
                        x-on:click="{{ confirmDialog('submitFeedback', 'ثبت نظر', 'نظر شما برای این پیشنهاد ثبت شود؟') }}">
                    ثبت نظر
                </x-ui.buttons.form>

            </div>
        </x-ui.forms.card>
    @endif

    {{-- ══ CEO DECISION ══ --}}
    @if($this->canDecide)
        <x-ui.forms.card wire:key="suggestion-decision-section">

            <x-ui.title icon="gavel" title="تصمیم نهایی"/>
            <p class="mt-3 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">«نیاز به تکمیل» پیشنهاد را برای توضیح بیشتر به مدیر واحد پیشنهاددهنده برمی‌گرداند. در صورت پذیرش، می‌توانید همین حالا مسئول اجرا و کار او را مشخص کنید.</p>

            <div class="mt-4 space-y-4">

                <x-ui.forms.radio label="تصمیم" name="decisionForm.decision" wire:model.live="decisionForm.decision" :options="$decisionForm::DECISIONS" mark/>

                <x-ui.forms.textarea
                    label="توضیح تصمیم"
                    name="decisionForm.decisionComment"
                    :rows="4"
                    wire:model="decisionForm.decisionComment"
                    :mark="in_array($decisionForm->decision, ['rejected', 'under_review'], true)"
                    :maximizable="true"
                />

                @if($decisionForm->decision === 'accepted')
                    <div wire:key="suggestion-decision-referral" class="rounded-xl overflow-hidden bg-[var(--md-sys-color-surface-variant)]/20">

                        <div class="flex items-center gap-2 px-4 py-3 bg-[var(--md-sys-color-surface-variant)]">
                            <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">
                                forward_to_inbox
                            </span>
                            <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">
                                ارجاع برای اقدام
                            </span>
                            <span class="text-xs text-[var(--md-sys-color-on-surface-variant)] mr-1">
                                (اختیاری)
                            </span>
                        </div>

                        <div class="p-3">
                            <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">واحدهای مسئول اجرا</label>
                            <x-dashboard.member-picker
                                wire:key="suggestion-detail-referral-picker"
                                model="decisionForm.referralDepts"
                                :candidates="collect($this->allDepartments)->map(fn ($label, $code) => ['id' => $code, 'name' => $label, 'title' => $this->allDepartmentTooltips[$code] ?? null])->values()->all()"
                                height="h-60"
                                live
                                placeholder="جستجوی واحد…"
                                list-label="نمایش فهرست واحدها"
                                no-result="واحدی با این نام یافت نشد"
                                empty-title="واحدی برای ارجاع وجود ندارد"
                            />
                            @if($msg = $errors->first('decisionForm.referralDepts') ?: $errors->first('decisionForm.referralDepts.*'))
                                <p wire:key="suggestion-detail-referral-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $msg }}</p>
                            @endif
                            <p class="mt-2 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">اگر واحدی انتخاب نکنید، پیشنهاد فقط پذیرفته می‌شود و منتظر ثبت اجرای واحدها نمی‌ماند. با انتخاب واحدها، پایان اجرا پس از اعلام تکمیل همهٔ آن‌ها ثبت می‌شود.</p>
                        </div>

                        @if($decisionForm->referralDepts)
                            <div wire:key="suggestion-referral-note"
                                class="p-4 border-t border-[var(--md-sys-color-outline-variant)]">
                                <x-ui.forms.textarea
                                    label="دستورالعمل اقدام"
                                    name="decisionForm.referralActions"
                                    :rows="3"
                                    wire:model="decisionForm.referralActions"
                                    placeholder="بنویسید هر واحد چه کاری باید انجام دهد."
                                    mark
                                    :maximizable="true"
                                />
                            </div>
                        @endif

                    </div>
                @endif

                <x-ui.buttons.form icon="gavel" loading="submitDecision"
                        x-on:click="{{ confirmDialog('submitDecision', 'ثبت تصمیم نهایی', 'تصمیم نهایی برای این پیشنهاد ثبت شود؟') }}">
                    ثبت تصمیم
                </x-ui.buttons.form>

            </div>
        </x-ui.forms.card>
    @endif

</div>

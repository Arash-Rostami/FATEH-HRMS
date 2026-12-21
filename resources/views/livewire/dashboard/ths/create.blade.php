@php
    $aiOn = thsAiOn();
    $aiTip = fn () => 'نوشتن هوشمند · ' . convertToPersian($this->aiLeft) . ' بار دیگر امروز';
    $aiNeedArea = 'ابتدا حوزهٔ درخواست را انتخاب کنید';
    $aiLong = 'برای دریافت پیشنهاد، متن را کوتاه‌تر کنید.';
    $aiShort = 'برای استفاده از دستیار، متن را کوتاه‌تر کنید';
    $aiLimits = $presenter->aiLimits();
    $aiLimitSubject = $aiLimits['subject'];
    $aiLimitDescription = $aiLimits['description'];
@endphp

<form wire:submit.prevent="submitTicket" class="space-y-6"
      x-data="{ uploading: false }" x-on:attach-busy="uploading = $event.detail.busy"
      @if($aiOn) data-ai-blank-text="جاهای خالی «____» را پر یا حذف کنید."
         x-on:submit.capture="aiGuardSubmit($event, $el.dataset.aiBlankText)"
         x-on:keydown.escape="aiSuggested && !$event.isComposing && $event.keyCode !== 229 && $event.target.closest('[data-ai-blank], [data-ai-chips]') && (aiUndo(), $event.stopPropagation())" @endif>

    @if($aiOn)
        <span class="sr-only" role="status" aria-live="polite" data-ai-working="در حال نوشتن…"
              x-text="aiLoading ? $el.dataset.aiWorking : ''"></span>
    @endif

    {{-- ── Section 1: Classification ── --}}
    <div class="space-y-4">
        <x-ui.title icon="tune" title="دسته‌بندی تیکت"/>

        <div class="flex flex-col md:flex-row md:items-start gap-5 md:[&_.md3-radio]:min-h-[70px] [&_.md3-radio]:bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_30%,var(--md-sys-color-surface))] dark:[&_.md3-radio]:bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_40%,var(--md-sys-color-surface))]">

            <div class="w-full md:w-1/4 md:flex-none min-w-0">
                <x-ui.forms.select label="واحد رسیدگی‌کننده" name="ticket.targetDepartment"
                                   wire:model.live="ticket.targetDepartment" icon="domain">
                    <option value="">انتخاب واحد...</option>
                    @unless(\App\Models\Department::anyHasCustomTicketOptions())
                        <option value="N/A">پشتیبانی عمومی</option>
                    @endunless
                    @foreach ($departmentOptions as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </x-ui.forms.select>
                <p class="max-md:hidden mt-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">واحدی را انتخاب کنید که باید به درخواست شما رسیدگی کند. سپس نوع و حوزهٔ درخواست را مشخص کنید.</p>
            </div>

            @if($this->ticket->targetDepartment !== '')
                <div wire:key="ths-create-fields" class="contents">
                <div class="w-full md:flex-1 min-w-0">
                <x-ui.forms.select label="نوع درخواست" name="ticket.requestType"
                                   wire:model.live="ticket.requestType" icon="category">
                    @foreach ($ticket->requestTypeOptions as  $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-ui.forms.select>
                </div>

                <div class="w-full md:flex-1 min-w-0 space-y-1.5">
                    <x-ui.forms.select label="حوزهٔ درخواست" name="ticket.requestArea"
                                       wire:model.live="ticket.requestArea" mark
                                       :icon="$presenter->requestAreaIcon($this->ticket->requestArea, $this->ticket->targetDepartment)">
                        @foreach($requestAreas as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.forms.select>

                    @if($typicalHint = $presenter->typicalHint($typicalMap, $this->ticket->requestType, $this->ticket->requestArea))
                        <p wire:key="ths-create-typical"
                           class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1.5">
                            <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-primary)]">schedule</span>
                            {{ $typicalHint }}؛ این زمان تقریبی است.
                        </p>
                    @endif
                </div>

                <div class="w-full md:flex-[1.3] min-w-0 space-y-1.5 [&_.md3-input-group>p]:sr-only">
                    <x-ui.forms.radio label="اولویت" name="ticket.priority" wire:model.live="ticket.priority"
                                      :options="[
                                          'low' => \App\Enums\TicketPriority::Low->getLabel(),
                                          'medium' => \App\Enums\TicketPriority::Medium->getLabel(),
                                          'high' => \App\Enums\TicketPriority::High->getLabel(),
                                      ]"/>
                    <p class="max-md:hidden text-[11px] text-[var(--md-sys-color-on-surface-variant)]">اولویت را بر اساس فوریت درخواست انتخاب کنید. پس از ثبت، فقط مدیر می‌تواند آن را تغییر دهد.</p>
                </div>
                </div>
            @endif

        </div>
    </div>

    @if($this->ticket->targetDepartment !== '')
        <div wire:key="ths-create-body" class="space-y-6">
        {{-- ── Section 2: Content + Attachments ── --}}
        <div wire:key="ths-create-content" class="space-y-4">

            <x-ui.title icon="edit_note" title="موضوع و شرح درخواست"/>
            @if($aiOn)
                <p wire:key="ths-create-ai-help" class="max-md:hidden text-[11px] text-[var(--md-sys-color-on-surface-variant)]">«نوشتن هوشمند» موضوع و شرح را پیشنهاد می‌دهد. متن و انتخاب‌های فرم به سرویس هوش مصنوعی فرستاده می‌شوند. اطلاعات محرمانه وارد نکنید.</p>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">

                <div class="lg:col-span-3 space-y-5">
                    <div @if($aiOn) class="relative" data-ai-blank="«____»" data-ai-next="ticket.description" x-bind:inert="aiLoading"
                         x-bind:class="{ 'ai-suggested': aiSuggested, 'ai-halo': aiLoading }" x-bind:aria-busy="aiLoading"
                         x-on:keydown.tab="!$event.shiftKey && aiBlanks > 0 && aiNextBlank($event.target) && $event.preventDefault()" @endif>
                        <x-ui.forms.input label="موضوع تیکت" name="ticket.subject"
                                          wire:model="ticket.subject" icon="label" mark>
                            @if($aiOn)
                                <x-slot:actions>
                                    <x-ui.buttons.ai-corner wire:key="ths-create-ai-subject" place="free" class="inset-y-0 left-0 -ml-3 aria-disabled:opacity-50 aria-disabled:cursor-not-allowed"
                                                            show="true" busy="false" label="پیشنهاد هوشمند"
                                                            :title="$aiTip()"
                                                            x-bind:title="$wire.ticket.requestArea === '' ? $el.dataset.aiNeed : (aiOverLimit($el) ? $el.dataset.aiShort : $el.dataset.aiTip)"
                                                            x-on:click="aiRun($el.dataset.aiNeed, $el)"
                                                            x-bind:aria-disabled="aiBlocked()"
                                                            :data-ai-need="$aiNeedArea"
                                                            :data-ai-tip="$aiTip()"
                                                            :data-ai-long="$aiLong"
                                                            :data-ai-short="$aiShort"
                                                            :data-ai-limit-subject="$aiLimitSubject"
                                                            :data-ai-limit-description="$aiLimitDescription"/>
                                </x-slot:actions>
                            @endif
                        </x-ui.forms.input>
                        <p class="max-md:hidden mt-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">در یک جمله بنویسید چه می‌خواهید یا چه مشکلی پیش آمده است.</p>
                        @if($aiOn)
                            <x-ui.loaders.ai-shimmer x-show="aiLoading" style="display: none;" class="rounded-t-lg"/>
                        @endif
                    </div>

                    <div>
                        <div @if($aiOn) class="relative" data-ai-blank="«____»" x-bind:inert="aiLoading"
                             x-bind:class="{ 'ai-suggested': aiSuggested, 'ai-halo': aiLoading }" x-bind:aria-busy="aiLoading"
                             x-on:keydown.tab="!$event.shiftKey && aiBlanks > 0 && aiNextBlank($event.target) && $event.preventDefault()" @endif>
                            <x-ui.forms.textarea label="شرح درخواست" name="ticket.description"
                                                 wire:model="ticket.description" icon="description" rows="5" :maximizable="true" mark>
                                @if($aiOn)
                                    <x-slot:actions>
                                        <x-ui.buttons.ai-corner wire:key="ths-create-ai-description" place="free" class="bottom-2 left-0 -ml-3 aria-disabled:opacity-50 aria-disabled:cursor-not-allowed"
                                                                show="true" busy="false" label="پیشنهاد هوشمند"
                                                                :title="$aiTip()"
                                                                x-bind:title="$wire.ticket.requestArea === '' ? $el.dataset.aiNeed : (aiOverLimit($el) ? $el.dataset.aiShort : $el.dataset.aiTip)"
                                                                x-on:click="aiRun($el.dataset.aiNeed, $el)"
                                                                x-bind:aria-disabled="aiBlocked()"
                                                                :data-ai-need="$aiNeedArea"
                                                                :data-ai-tip="$aiTip()"
                                                                :data-ai-long="$aiLong"
                                                                :data-ai-short="$aiShort"
                                                                :data-ai-limit-subject="$aiLimitSubject"
                                                                :data-ai-limit-description="$aiLimitDescription"/>
                                    </x-slot:actions>
                                @endif
                            </x-ui.forms.textarea>
                            <p class="max-md:hidden mt-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">بنویسید در کدام بخش چه کاری انجام دادید و چه اتفاقی افتاد. اگر خطایی دیدید، متن آن را بنویسید یا تصویرش را پیوست کنید.</p>
                            @if($aiOn)
                                <x-ui.loaders.ai-shimmer x-show="aiLoading" style="display: none;" class="rounded-t-lg"/>
                            @endif
                        </div>

                        @if($aiOn)
                            <div wire:key="ths-create-ai-chips" data-ai-chips aria-live="polite" aria-atomic="true" x-bind:inert="aiLoading" x-show="aiSuggested || aiQuestion || aiBlankLeft() > 0 || aiReady()" style="display: none;"
                                 class="mt-2 flex flex-wrap items-center gap-2">
                                <x-ui.badge x-show="aiSuggested && aiSource === 'ai'" style="display: none;"
                                            class="!bg-[var(--ai-bg)] !text-[var(--ai-text)] animate-slide-up-fade motion-reduce:!animate-none animate-delay-0">
                                    پیش‌نویس هوش مصنوعی
                                </x-ui.badge>
                                <x-ui.badge x-show="aiSuggested && aiSource === 'skeleton'" style="display: none;"
                                            class="animate-slide-up-fade motion-reduce:!animate-none animate-delay-0">
                                    الگوی آماده
                                </x-ui.badge>
                                <button type="button" x-ref="aiAccept" x-show="aiSuggested" style="display: none;"
                                        x-on:click="aiAccept()"
                                        class="rounded-lg animate-slide-up-fade motion-reduce:!animate-none animate-delay-100 transition-transform active:scale-95">
                                    <x-ui.badge variant="info">پذیرش ↵</x-ui.badge>
                                </button>
                                <button type="button" x-show="aiSuggested" style="display: none;"
                                        x-on:click="aiUndo(); aiFocus()"
                                        class="rounded-lg animate-slide-up-fade motion-reduce:!animate-none animate-delay-150 transition-transform active:scale-95">
                                    <x-ui.badge>بازگشت متن قبلی Esc</x-ui.badge>
                                </button>
                                <button type="button" aria-label="نوشتن پیشنهاد دیگر" x-show="aiSuggested && !aiLoading" style="display: none;"
                                        x-on:click="aiAgain()"
                                        class="rounded-lg animate-slide-up-fade motion-reduce:!animate-none animate-delay-200 transition-transform active:scale-95">
                                    <x-ui.badge class="gap-1">
                                        <span class="material-symbols-rounded text-[14px]">refresh</span>
                                        پیشنهاد دیگر
                                    </x-ui.badge>
                                </button>
                                <x-ui.badge x-show="aiReady()" style="display: none;"
                                            class="gap-1 !bg-[var(--tool-sage-bg)] !text-[var(--tool-sage-text)] animate-slide-up-fade motion-reduce:!animate-none animate-delay-300">
                                    <span class="material-symbols-rounded text-[14px]">check_circle</span>
                                    جاهای خالی تکمیل شد
                                </x-ui.badge>
                                <button type="button" aria-label="پرکردن جای خالی بعدی" x-show="aiBlankLeft() > 0" style="display: none;"
                                        x-on:click="aiJumpBlank()"
                                        class="rounded-lg animate-slide-up-fade motion-reduce:!animate-none animate-delay-300 transition-transform active:scale-95">
                                    <x-ui.badge class="!bg-[var(--tool-gold-bg)] !text-[var(--tool-gold-text)]">
                                        جاهای خالی را پر کنید (<span x-text="aiBlankLeft().toLocaleString('fa-IR')"></span>)
                                    </x-ui.badge>
                                </button>
                                <button type="button" wire:key="ths-create-ai-question" x-show="aiQuestion" style="display: none;"
                                        x-on:click="aiAsk()"
                                        class="max-w-full rounded-lg animate-slide-up-fade motion-reduce:!animate-none animate-delay-400 transition-transform active:scale-95">
                                    <x-ui.badge class="!bg-[var(--ai-bg)] !text-[var(--ai-text)] animate-alert-soft gap-1 whitespace-normal text-start">
                                        <span class="material-symbols-rounded text-[14px]">help</span>
                                        <span x-text="aiQuestion"></span>
                                    </x-ui.badge>
                                </button>
                                <x-ui.quota-meter wire:key="ths-ai-quota-usage" class="ms-auto w-48" :icon="null"
                                                  label="سهمیهٔ نوشتن هوشمند" aria="سهمیهٔ نوشتن هوشمند"
                                                  :used="$this->aiMeter['used']" :cap="$this->aiMeter['cap']"
                                                  :pct="$this->aiMeter['pct']" :tone="$this->aiMeter['tone']"/>
                            </div>
                        @endif
                    </div>
                </div>

                <div
                    class="lg:col-span-2 bg-[var(--md-sys-color-surface-variant)]/20 rounded-xl overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-3">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-rounded text-[var(--md-sys-color-primary)] text-base">attach_file</span>
                            <span class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">پیوست‌ها</span>
                            <x-ui.badge class="!px-2 !py-0.5 !text-[10px]">اختیاری</x-ui.badge>
                        </div>
                    </div>

                    <div class="p-3">
                        <x-ui.forms.attach wire:model="ticket.files"
                                           :accept="uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text')"
                                           :max-kb="config('uploads.document')"
                                           :max-files="config('uploads.max_files.reply')"
                                           mimes="PDF، Word، Excel، تصویر و Markdown"
                                           :files="$ticket->files"
                                           :error="collect($errors->get('ticket.files*'))->flatten()->all()"
                                           remove="removeTicketFile"
                                           clear="$set('ticket.files', [])" />
                    </div>
                </div>

            </div>
        </div>

        {{-- ── Actions ── --}}
        <div
            class="flex items-center justify-between gap-3 pt-2 border-t border-[var(--md-sys-color-outline-variant)]/50">
            <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] hidden sm:flex items-center gap-1.5">
                <span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-primary)]">info</span>
                کادرهای ستاره‌دار را پر کنید.
            </p>
            <x-ui.buttons.submit
                target="submitTicket"
                wire:target="submitTicket"
                x-bind:disabled="uploading"
                text="ثبت درخواست"
                loading-text="در حال ارسال..."
                icon="task_alt"
                class="px-6 h-11 font-bold rounded-xl ms-auto"
            />
        </div>
        </div>
    @endif
</form>

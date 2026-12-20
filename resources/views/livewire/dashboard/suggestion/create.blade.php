<div wire:key="suggestion-panel-create" class="space-y-4 suggestion-form-enter" x-data="{ uploading: false }" x-on:attach-busy="uploading = $event.detail.busy">

        <x-ui.forms.card>
        <div class="mb-6 flex items-center gap-4 max-md:flex-wrap">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]">
                <span class="material-symbols-rounded text-2xl">edit_note</span>
            </div>

            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-bold text-[var(--md-sys-color-on-surface)]">
                    ثبت پیشنهاد جدید
                </h2>
                <p class="max-md:hidden text-[11px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)]">
                    مشکل فعلی، راه‌حل و فایدهٔ پیشنهادتان را توضیح دهید.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2 max-md:basis-full">
                <x-ui.buttons.form variant="tonal" icon="schema" :href="asset('build/assets/img/suggestion.png')" data-type="image" data-fancybox="suggestion-flowchart" data-caption="نمودار روند بررسی پیشنهاد">
                    راهنما
                </x-ui.buttons.form>

                <x-ui.modals.close-button close="$wire.set('panel', 'empty')" label="بستن فرم"/>
            </div>
        </div>

            <x-ui.stepper wire:key="suggestion-create-stepper" :steps="$this->createSteps" class="mb-8"/>

            <x-ui.title icon="description" title="اطلاعات پایه"/>

            <div class="grid grid-cols-1 gap-5">
                <div class="space-y-4">
                    <x-ui.forms.input label="عنوان پیشنهاد" name="form.title" wire:model.blur="form.title" mark/>
                    <x-ui.forms.textarea label="شرح پیشنهاد" name="form.descriptionSelf" :rows="5" wire:model.blur="form.descriptionSelf" :maximizable="true" mark/>
                    <p class="max-md:hidden text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">مشکل فعلی چیست؟ چه راه‌حلی پیشنهاد می‌کنید و چه فایده‌ای دارد؟ اگر هزینه یا زمان را برآورد کرده‌اید، اینجا بنویسید.</p>
                </div>

                <div>
                    <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">واحدهای مرتبط</label>
                    <x-dashboard.member-picker
                        wire:key="suggestion-create-departments-picker"
                        model="form.departments"
                        :live="true"
                        :candidates="collect($this->availableDepartments)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-56"
                        placeholder="جستجوی واحد…"
                        list-label="نمایش فهرست واحدها"
                        no-result="واحدی با این نام یافت نشد"
                        empty-title="واحدی برای انتخاب وجود ندارد"
                    />
                    @if($msg = $errors->first('form.departments') ?: $errors->first('form.departments.*'))
                        <p wire:key="suggestion-create-departments-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $msg }}</p>
                    @endif

                    <p class="max-md:hidden mt-1.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                        فقط واحدهایی را انتخاب کنید که باید نظر بدهند. واحد خودتان خودکار اضافه می‌شود.
                    </p>
                </div>
            </div>
            <div class="mt-10">
                <x-ui.title icon="rule" title="دسته‌بندی و اهداف"/>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <div>
                    <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                        <span class="material-symbols-rounded text-base text-[var(--md-sys-color-secondary)]">lightbulb</span>
                        پیشنهاد با کدام اصل سازمان هماهنگ است؟
                    </p>

                    <x-dashboard.member-picker
                        wire:key="suggestion-create-rule-picker"
                        mark
                        model="form.rule"
                        :live="true"
                        :candidates="collect($rules)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-48"
                        :search="false"
                        list-label="نمایش فهرست اصول سازمان"
                        no-result="اصلی یافت نشد"
                        empty-title="اصلی برای انتخاب وجود ندارد"
                    />
                    @if($msg = $errors->first('form.rule') ?: $errors->first('form.rule.*'))
                        <p wire:key="suggestion-create-rule-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $msg }}</p>
                    @endif
                </div>

                <div>
                    <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                        <span class="material-symbols-rounded text-base text-[var(--md-sys-color-secondary)]">rocket_launch</span>
                        این پیشنهاد موجب کدام بهبودها خواهد شد؟
                    </p>

                    <x-dashboard.member-picker
                        wire:key="suggestion-create-purpose-picker"
                        mark
                        model="form.purpose"
                        :live="true"
                        :candidates="collect($purposes)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-48"
                        :search="false"
                        list-label="نمایش فهرست بهبودها"
                        no-result="بهبودی یافت نشد"
                        empty-title="بهبودی برای انتخاب وجود ندارد"
                    />
                    @if($msg = $errors->first('form.purpose') ?: $errors->first('form.purpose.*'))
                        <p wire:key="suggestion-create-purpose-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $msg }}</p>
                    @endif
                </div>
            </div>

            <div class="mt-6">
                <x-ui.forms.radio label="اولویت پیگیری" name="form.priority" wire:model="form.priority" :options="$priorities" mark/>
            </div>

            <div class="mt-8">
                <x-ui.title icon="attach_file" title="فایل ضمیمه"/>
            </div>

            <x-ui.forms.attach wire:model="form.attachment" input-id="suggestion-attachment" :multiple="false" :accept="uploadMimes('pdf', 'photo', 'webp', 'text')" mimes="PDF، JPG، PNG، WebP یا Markdown" :max-kb="config('uploads.document')" :files="$this->form->attachment" remove="$set('form.attachment', null)" :preview="true" :error="$errors->get('form.attachment')"/>
        </x-ui.forms.card>

        <x-ui.forms.card class="!p-0">

            <x-ui.buttons.toggle wire:click="$toggle('form.selfFill')" :checked="$this->form->selfFill" icon="group" title="ثبت نظر واحدها توسط من" description="اگر نظر واحدها را از قبل گرفته‌اید، این گزینه را روشن کنید. نظرهای واردشده، در روند بررسی پاسخ همان واحدها حساب می‌شوند." name="form.selfFill" bordered="true"/>

            @if($this->form->selfFill)
                <div wire:key="suggestion-selffill-block" class="border-t border-[var(--md-sys-color-outline-variant)]/40">

                    <div class="p-5">
                        <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                            <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">group</span>
                            نظر واحد خودتان
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-ui.forms.radio label="نظر واحد خودتان" name="form.feedbackTeam" wire:model="form.feedbackTeam" :options="$reviewFeedback"/>
                            <x-ui.forms.textarea label="توضیح نظر واحد شما" name="form.descriptionTeam" :rows="4" wire:model="form.descriptionTeam" :maximizable="true"/>
                        </div>
                    </div>

                    @foreach($this->form->departments as $dept)
                        <div wire:key="suggestion-selffill-dept-{{ $dept }}" class="px-5 pb-5 pt-4 border-t border-[var(--md-sys-color-outline-variant)]/40">
                            <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                                <span class="material-symbols-rounded text-base text-[var(--md-sys-color-secondary)]">corporate_fare</span>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold text-[var(--md-sys-color-on-secondary-container)] bg-[var(--md-sys-color-secondary-container)]">
                                    {{ $this->departmentNames[$dept] ?? $dept }}
                                </span>
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <x-ui.forms.radio label="نظر این واحد" name="form.feedback.{{ $dept }}" wire:model="form.feedback.{{ $dept }}" :options="$reviewFeedback"/>
                                <x-ui.forms.textarea label="توضیحات" name="form.descriptionDepts.{{ $dept }}" :rows="4" wire:model="form.descriptionDepts.{{ $dept }}" :maximizable="true"/>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.forms.card>

    <div class="flex justify-center gap-3 pb-8">
        <x-ui.buttons.form variant="tonal" wire:click="$set('panel', 'empty')">
            انصراف
        </x-ui.buttons.form>

        <x-ui.buttons.form loading="submit" wire:click="submit" x-bind:disabled="uploading">
            ارسال
        </x-ui.buttons.form>
    </div>

</div>

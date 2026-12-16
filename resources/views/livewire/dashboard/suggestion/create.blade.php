<div wire:key="suggestion-panel-create" class="space-y-4 suggestion-form-enter">

    <div class="rounded-2xl overflow-hidden shadow-sm relative bg-[var(--md-sys-color-surface)]">
        <div class="absolute inset-0 pointer-events-none bg-[var(--md-sys-color-primary-container)]"></div>
        <div class="absolute -left-8 -top-8 w-48 h-48 rounded-xl pointer-events-none bg-[var(--md-sys-color-primary-container)]"></div>

        <div class="relative p-5 md:p-6 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shadow bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]">
                <span class="material-symbols-rounded text-2xl">edit_note</span>
            </div>

            <div class="flex-1">
                <h2 class="text-xl font-bold bg-[var(--md-sys-color-primary-container)]">
                    ثبت پیشنهاد جدید
                </h2>
                <p class="max-md:hidden text-[11px] mt-0.5" style="color: color-mix(in srgb, var(--md-sys-color-on-primary-container) 65%, transparent)">
                    مشکل فعلی، راه‌حل و فایدهٔ پیشنهادتان را توضیح دهید.
                </p>
            </div>

            <div class="scale-70">
                <x-ui.buttons.form :href="asset('build/assets/img/suggestion.png')" data-type="image" data-fancybox="suggestion-flowchart" data-caption="نمودار روند بررسی پیشنهاد" title="راهنما">
                    <span class="material-symbols-rounded text-base relative top-1">schema</span>
                    <span class="relative bottom-1">راهنما</span>
                </x-ui.buttons.form>

                <x-ui.buttons.form wire:click="$set('panel', 'empty')" class="pb-0" title="بستن فرم">
                    <span class="material-symbols-rounded text-base relative top-1">close</span>
                </x-ui.buttons.form>
            </div>
        </div>
    </div>

    <div class="bg-[var(--md-sys-color-surface)]">
        <x-ui.forms.card>
            <x-ui.title icon="description" title="اطلاعات پایه"/>

            <div class="grid grid-cols-1 gap-5">
                <div class="space-y-4">
                    <x-ui.forms.input label="عنوان پیشنهاد" name="form.title" wire:model="form.title" mark/>
                    <x-ui.forms.textarea label="شرح پیشنهاد" name="form.descriptionSelf" :rows="5" wire:model="form.descriptionSelf" :maximizable="true" mark/>
                    <p class="max-md:hidden text-[11px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">مشکل فعلی چیست؟ چه راه‌حلی پیشنهاد می‌کنید و چه فایده‌ای دارد؟ اگر هزینه یا زمان را برآورد کرده‌اید، اینجا بنویسید.</p>
                </div>

                <div>
                    <label class="text-sm font-bold text-[var(--md-sys-color-on-surface)] mb-2 block">واحدهای مرتبط</label>
                    <x-dashboard.member-picker
                        wire:key="suggestion-create-departments-picker"
                        model="form.departments"
                        :candidates="collect($this->availableDepartments)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-56"
                        placeholder="جستجوی واحد..."
                        list-label="نمایش فهرست واحدها"
                        no-result="واحدی با این نام یافت نشد"
                        empty-title="واحدی برای انتخاب وجود ندارد."
                    />
                    @error('form.departments') <p wire:key="suggestion-create-departments-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p> @enderror

                    <p class="max-md:hidden mt-1.5 text-[11px]" style="color: var(--md-sys-color-on-surface-variant)">
                        فقط واحدهایی را انتخاب کنید که باید نظر بدهند. واحد خودتان خودکار اضافه می‌شود.
                    </p>
                </div>
            </div>
        </x-ui.forms.card>
    </div>

    <div class="bg-[var(--md-sys-color-surface)]">
        <x-ui.forms.card>
            <x-ui.title icon="rule" title="دسته‌بندی و اهداف"/>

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
                        :candidates="collect($rules)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-48"
                        :search="false"
                        list-label="نمایش فهرست اصول سازمان"
                        no-result="اصلی یافت نشد"
                        empty-title="اصلی برای انتخاب وجود ندارد."
                    />
                    @error('form.rule') <p wire:key="suggestion-create-rule-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p> @enderror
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
                        :candidates="collect($purposes)->map(fn ($label, $code) => ['id' => $code, 'name' => $label])->values()->all()"
                        height="h-48"
                        :search="false"
                        list-label="نمایش فهرست بهبودها"
                        no-result="بهبودی یافت نشد"
                        empty-title="بهبودی برای انتخاب وجود ندارد."
                    />
                    @error('form.purpose') <p wire:key="suggestion-create-purpose-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6">
                <x-ui.forms.radio label="اولویت پیگیری" name="form.priority" wire:model="form.priority" :options="\App\Models\Suggestion::PRIORITIES"/>
            </div>
        </x-ui.forms.card>
    </div>

    <div class="bg-[var(--md-sys-color-surface)]">
        <x-ui.forms.card>
            <x-ui.title icon="attach_file" title="فایل ضمیمه"/>

            <div>
                @if($this->form->attachment)
                    <div wire:key="suggestion-attachment-preview" class="flex items-center justify-between p-4 rounded-xl bg-[var(--md-sys-color-surface-variant)]">
                        <div class="flex items-center gap-4 overflow-hidden">
                            @if(in_array(strtolower($this->form->attachment->extension()), ['png', 'jpg', 'jpeg', 'webp']))
                                <a wire:key="suggestion-attachment-image" href="{{ $this->form->attachment->temporaryUrl() }}" target="_blank" class="shrink-0 w-16 h-16 rounded-xl overflow-hidden hover:brightness-90 transition-all cursor-zoom-in">
                                    <img src="{{ $this->form->attachment->temporaryUrl() }}" class="w-full h-full object-cover" alt="پیش‌نمایش پیوست">
                                </a>
                            @else
                                <div wire:key="suggestion-attachment-file" class="shrink-0 w-16 h-16 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] flex items-center justify-center">
                                    <span class="material-symbols-rounded text-3xl">description</span>
                                </div>
                            @endif

                            <div class="flex flex-col min-w-0">
                                <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)] truncate" dir="ltr">
                                    {{ $this->form->attachment->getClientOriginalName() }}
                                </span>
                                <span class="text-xs text-[var(--md-sys-color-on-surface-variant)] mt-1">
                                    {{ round($this->form->attachment->getSize() / 1024, 2) }} KB
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if(in_array(strtolower($this->form->attachment->extension()), ['png', 'jpg', 'jpeg', 'webp']))
                                <x-ui.buttons.form wire:key="suggestion-attachment-view" variant="tonal" size="icon" icon="visibility" href="{{ $this->form->attachment->temporaryUrl() }}" target="_blank" title="مشاهده فایل" aria-label="مشاهده فایل"/>
                            @endif
                            <x-ui.buttons.form variant="tonal" size="icon" icon="delete" wire:click="$set('form.attachment', null)" x-on:click="uploading = false; progress = 0" title="حذف فایل" aria-label="حذف فایل"/>
                        </div>
                    </div>
                @else
                    <label wire:key="suggestion-attachment-picker" for="suggestion-attachment"
                           class="flex flex-col items-center justify-center h-32 rounded-xl border-2 border-dashed cursor-pointer transition-all"
                           :class="uploading ? 'opacity-60 cursor-wait' : 'hover:brightness-95'"
                           style="border-color: color-mix(in srgb, var(--md-sys-color-outline-variant) 65%, transparent); background: var(--md-sys-color-surface-variant)">

                        <div x-show="!uploading" class="text-center pointer-events-none flex flex-col items-center">
                            <span class="material-symbols-rounded text-4xl block mb-2 text-[var(--md-sys-color-on-surface-variant)]">upload_file</span>
                            <p class="text-sm font-bold text-[var(--md-sys-color-on-surface-variant)]">انتخاب فایل</p>
                            <p class="text-[11px] mt-1" style="color: color-mix(in srgb, var(--md-sys-color-on-surface-variant) 65%, transparent)">PDF, PNG, JPG, WEBP — حداکثر ۱۰ مگابایت</p>
                        </div>

                        <div x-show="uploading" class="w-1/2 flex flex-col items-center gap-2">
                            <span class="text-sm font-bold text-[var(--md-sys-color-primary)]">در حال بارگذاری...</span>
                            <progress :value="progress" max="100" class="w-full rounded-xl h-1.5 overflow-hidden accent-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-outline-variant)]"></progress>
                        </div>

                        <input id="suggestion-attachment" type="file" wire:model="form.attachment" class="hidden" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    </label>
                @endif
            </div>

            @error('form.attachment')
            <p wire:key="suggestion-create-attachment-error" class="flex items-center gap-1 mt-2 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p>
            @enderror
        </x-ui.forms.card>
    </div>

    <div class="bg-[var(--md-sys-color-surface)]">
        <x-ui.forms.card class="!p-0">

            <x-ui.buttons.toggle wire:click="$toggle('form.selfFill')" :checked="$this->form->selfFill" icon="group" title="ثبت نظر واحدها توسط من" description="اگر نظر واحدها را از قبل گرفته‌اید، این گزینه را روشن کنید. نظرهای واردشده، در روند بررسی پاسخ همان واحدها حساب می‌شوند." name="form.selfFill" bordered="true"/>

            @if($this->form->selfFill)
                <div wire:key="suggestion-selffill-block" style="border-top: 1px solid color-mix(in srgb, var(--md-sys-color-outline-variant) 40%, transparent)">

                    <div class="p-5">
                        <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                            <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">group</span>
                            نظر واحد خودتان
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-ui.forms.radio label="نظر واحد خودتان" name="form.feedbackTeam" wire:model="form.feedbackTeam" :options="collect($reviewFeedback)->except(['incomplete', 'unknown'])->all()"/>
                            <x-ui.forms.textarea label="توضیح نظر واحد شما" name="form.descriptionTeam" :rows="4" wire:model="form.descriptionTeam" :maximizable="true"/>
                        </div>
                    </div>

                    @foreach($this->form->departments as $dept)
                        <div wire:key="suggestion-selffill-dept-{{ $dept }}" class="px-5 pb-5 pt-4" style="border-top: 1px solid color-mix(in srgb, var(--md-sys-color-outline-variant) 30%, transparent)">
                            <p class="text-sm font-bold mb-3 flex items-center gap-2 text-[var(--md-sys-color-on-surface)]">
                                <span class="material-symbols-rounded text-base text-[var(--md-sys-color-secondary)]">corporate_fare</span>
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold text-[var(--md-sys-color-on-secondary-container)] bg-[var(--md-sys-color-secondary-container)]">
                                    {{ $this->departmentNames[$dept] ?? $dept }}
                                </span>
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <x-ui.forms.radio label="نظر این واحد" name="form.feedback.{{ $dept }}" wire:model="form.feedback.{{ $dept }}" :options="collect($reviewFeedback)->except(['incomplete', 'unknown'])->all()"/>
                                <x-ui.forms.textarea label="توضیحات" name="descriptionDepts.{{ $dept }}" :rows="4" wire:model="form.descriptionDepts.{{ $dept }}" :maximizable="true"/>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.forms.card>
    </div>

    <div class="flex justify-center gap-3 pb-8">
        <x-ui.buttons.form variant="tonal" wire:click="$set('panel', 'empty')">
            انصراف
        </x-ui.buttons.form>

        <x-ui.buttons.form loading="submit" wire:click="submit">
            ارسال
        </x-ui.buttons.form>
    </div>

</div>

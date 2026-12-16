@php $customSchema = $this->customSchema(); @endphp

<div x-show="formTab === 'meta'" x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
     class="space-y-4">
    @if(!empty($customSchema))
        <div wire:key="taskboard-form-meta-schema" class="contents">
        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">مدیر پروژه این قسمت‌ها را برای اطلاعات موردنیاز هر وظیفه تعریف کرده است. فقط اطلاعات مرتبط با این کار را وارد کنید.</p>

        @foreach($customSchema as $key => $def)
            <x-ui.forms.input label="{{ $def['label'] ?? $key }}" name="form.meta.{{ $key }}"
                              wire:model="form.meta.{{ $key }}" :disabled="$isReadOnly" dir="auto"
                              wire:key="meta-schema-{{ $key }}"/>
        @endforeach
        </div>
    @else
        <div wire:key="taskboard-form-meta-free" class="contents">
        <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] px-1">اگر اطلاعات دیگری لازم دارید، نام و متن آن را اضافه کنید؛ مثلاً نام tracking_code و متن «شمارهٔ پیگیری ۱۲۳». نام فقط حروف کوچک انگلیسی، رقم و زیرخط (_) می‌پذیرد. اگر نیازی ندارید، این بخش را خالی بگذارید.</p>

        <div class="space-y-2">
            @forelse($form->meta as $key => $value)
                <div class="flex gap-2 items-center" wire:key="meta-free-{{ $key }}">
                    <div class="flex-1">
                        <x-ui.forms.input label="{{ $key }}" name="form.meta.{{ $key }}"
                                          wire:model="form.meta.{{ $key }}" :disabled="$isReadOnly" dir="auto"/>
                    </div>
                    @unless($isReadOnly)
                        <button type="button" wire:click="removeMetaKey('{{ $key }}')" title="حذف این اطلاعات"
                                class="shrink-0 w-9 h-9 rounded-xl flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-error-container)] hover:text-[var(--md-sys-color-error)] transition-colors">
                            <span class="material-symbols-rounded text-base">close</span>
                        </button>
                    @endunless
                </div>
            @empty
                <div wire:key="taskboard-form-meta-empty" class="contents">
                    <x-ui.empty icon="sell" title="هنوز اطلاعات دلخواهی ثبت نشده است."/>
                </div>
            @endforelse

            @unless($isReadOnly)
                <div class="flex gap-2 items-end pt-2 border-t border-[var(--md-sys-color-outline-variant)]/30">
                    <div class="w-1/3">
                        <x-ui.forms.input label="نام فیلد (انگلیسی)" name="newMetaKey" wire:model="newMetaKey" dir="ltr"/>
                    </div>
                    <div class="flex-1">
                        <x-ui.forms.input label="متن اطلاعات" name="newMetaValue" wire:model="newMetaValue" dir="auto"/>
                    </div>
                    <x-ui.buttons.form size="icon" icon="add" wire:click="addMetaKey" loading="addMetaKey" class="shrink-0 mb-2" aria-label="افزودن" title="افزودن"/>
                </div>
            @endunless
        </div>
        </div>
    @endif

    @error('form.meta')
    <p wire:key="taskboard-form-meta-error" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in"><span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}</p>
    @enderror
</div>

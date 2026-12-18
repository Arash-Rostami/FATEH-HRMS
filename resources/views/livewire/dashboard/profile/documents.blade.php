<div class="space-y-5 animate-[fade-in_0.4s_ease-out]" dir="rtl">

    <div class="relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] p-5">
        <div class="absolute -right-4 -top-4 opacity-[0.08] pointer-events-none">
            <span class="material-symbols-rounded text-[100px]">cloud_upload</span>
        </div>

        <div class="relative z-10 flex gap-4 items-start md:items-center">
            <div class="w-10 h-10 flex-shrink-0 mt-1 rounded-xl bg-[var(--md-sys-color-tertiary)] text-[var(--md-sys-color-on-tertiary)] flex items-center justify-center shadow-inner">
                <span class="material-symbols-rounded text-[22px]">info</span>
            </div>

            <div class="flex-1">
                <h3 class="text-sm font-bold tracking-tight mb-2">مدارک لازم برای تکمیل پرونده</h3>
                @php
                    $docTypes = collect(explode(',', uploadMimes('pdf', 'photo', 'webp')))->unique()->reject(fn ($e) => $e === 'jpeg')->map(fn ($e) => strtoupper($e))->values();
                    $docMb = convertToPersian((string) round(config('uploads.document') / 1024, 1));
                @endphp
                <p class="text-xs opacity-90 leading-relaxed mb-4">
                    فایل خوانا با قالب {{ $docTypes->slice(0, -1)->implode('، ') }} یا {{ $docTypes->last() }} و حداکثر حجم {{ $docMb }} مگابایت انتخاب کنید. قبل از ثبت نهایی، فایل را بررسی کنید. پس از ثبت، تغییر فایل از این صفحه ممکن نیست.
                </p>

                <ul class="text-xs opacity-90 leading-relaxed space-y-3">
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-rounded text-[16px] opacity-80 shrink-0">document_scanner</span>
                        <span>تصاویر مدارک را صاف، روشن و خوانا بارگذاری کنید.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-rounded text-[16px] opacity-80 shrink-0">group</span>
                        <span>علاوه بر مدارک هویتی خود، تصویر <strong>تمامی صفحات</strong> شناسنامه همسر و فرزندان را بارگذاری کنید.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-rounded text-[16px] opacity-80 shrink-0">policy</span>
                        <span>تصویر گواهی معتبر عدم سوء پیشینه کیفری را بارگذاری کنید.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-rounded text-[16px] opacity-80 shrink-0">account_balance</span>
                        <span>یک برگه بانکی با شماره حساب فعال به نام خودتان در <strong>بانک تجارت</strong> بارگذاری کنید.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="bg-[var(--md-sys-color-surface)] rounded-2xl overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b border-[var(--md-sys-color-outline-variant)]/60 flex items-center gap-3">
            <span class="material-symbols-rounded text-[var(--md-sys-color-primary)] text-xl">folder_open</span>
            <div>
                <h3 class="font-bold text-[var(--md-sys-color-on-surface)] text-sm">بارگذاری مدارک هویتی</h3>
                <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] mt-0.5">برای هر مدرک، تصویر کامل و خوانای آن را بارگذاری کنید.</p>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($standardTypes as $key => $type)
                    @php
                        $doc = $presenter->docStatus($parsedAttachments, $resetAction, $form, $key);
                        $uploadedDoc = $doc['uploadedDoc'];
                        $status = $doc['status'];
                    @endphp

                    <div
                        class="group relative flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] overflow-hidden transition-all duration-200 shadow-sm">
                        @unless(in_array($status, ['pending', 'rejected']))
                            <x-ui.card-bar/>
                        @endunless

                        <div class="h-[3px] w-full
                            {{ $status === 'approved' ? 'bg-[var(--md-sys-color-primary)]' :
                               ($status === 'pending'  ? 'bg-[var(--md-sys-color-tertiary)]' :
                               ($status === 'rejected' ? 'bg-[var(--md-sys-color-error)]' : 'bg-[var(--md-sys-color-outline-variant)]')) }}"
                             style="{{ $status === 'approved' ? 'box-shadow: 0 0 8px color-mix(in srgb, var(--md-sys-color-primary) 50%, transparent)' : '' }}">
                        </div>

                        <div class="p-4 flex flex-col gap-3 h-full">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0
                                    {{ $status === 'approved' ? 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' :
                                       ($status === 'pending'  ? 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' :
                                       ($status === 'rejected' ? 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]' :
                                        'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]')) }}">
                                    <span class="material-symbols-rounded text-[18px]">
                                        {{ $status === 'approved' ? 'check_circle' : ($status === 'pending' ? 'hourglass_top' : ($status === 'rejected' ? 'cancel' : 'upload_file')) }}
                                    </span>
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="font-bold text-sm text-[var(--md-sys-color-on-surface)] leading-tight">{{ $type['label'] }}</h4>
                                    <span class="text-[10px] font-medium
                                        {{ $status === 'approved' ? 'text-[var(--md-sys-color-primary)]' :
                                           ($status === 'pending'  ? 'text-[var(--md-sys-color-tertiary)]' :
                                           ($status === 'rejected' ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface-variant)]')) }}">
                                        {{ $status === 'approved' ? 'تأیید شده' : ($status === 'pending' ? 'در انتظار تأیید' : ($status === 'rejected' ? 'رد شده' : 'بارگذاری نشده')) }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-auto">
                                @if($status === 'empty')
                                    <div wire:key="profile-doc-{{ $key }}-empty" class="contents">
                                    <label for="file-{{ $key }}"
                                           class="flex items-center justify-center gap-2 w-full py-2.5 border border-dashed border-[var(--md-sys-color-outline-variant)] rounded-xl cursor-pointer text-xs font-bold text-[var(--md-sys-color-on-surface-variant)] hover:border-[var(--md-sys-color-primary)] hover:text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-primary)]/5 transition-all">
                                        <span class="material-symbols-rounded text-base">cloud_upload</span>
                                        انتخاب فایل
                                        <input type="file" id="file-{{ $key }}" wire:model="form.files.{{ $key }}"
                                               class="hidden" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                    </label>
                                    <div wire:loading wire:target="form.files.{{ $key }}"
                                         class="text-center mt-2 text-[10px] text-[var(--md-sys-color-primary)] font-bold animate-pulse">
                                        در حال آماده‌سازی...
                                    </div>
                                    @error("form.files.{$key}")
                                    <p class="text-[11px] text-[var(--md-sys-color-error)] mt-2 font-medium">{{ $message }}</p>
                                    @enderror
                                    </div>
                                @elseif($status === 'pending')
                                    <div wire:key="profile-doc-{{ $key }}-pending"
                                        class="flex items-center justify-between bg-[var(--md-sys-color-tertiary-container)]/30 px-3 py-2 rounded-xl">
                                        <span class="text-[11px] font-bold text-[var(--md-sys-color-tertiary)]">در انتظار تأیید</span>
                                        @if($resetAction->hasFile($form, $key))
                                            <button type="button" wire:click.prevent="removeFile('{{ $key }}')"
                                                    class="text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)] p-1 rounded-lg transition-colors">
                                                <span class="material-symbols-rounded text-[16px]">close</span>
                                            </button>
                                        @endif
                                    </div>
                                @elseif($status === 'approved')
                                    <x-ui.buttons.form wire:key="profile-doc-{{ $key }}-approved" :href="$uploadedDoc['url']" target="_blank" icon="visibility" class="w-full !text-xs">
                                        مشاهده مدرک
                                    </x-ui.buttons.form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <button type="button" wire:click="openCustomModal"
                        class="group relative overflow-hidden flex flex-col items-center justify-center gap-3 rounded-2xl p-6 hover:bg-[var(--md-sys-color-primary)]/5 transition-all min-h-[140px] bg-[var(--md-sys-color-surface-container-highest)]">
                    <x-ui.card-bar/>
                    <div
                        class="w-12 h-12 rounded-xl bg-[var(--md-sys-color-surface-variant)] group-hover:bg-[var(--md-sys-color-primary-container)] flex items-center justify-center transition-colors">
                        <span
                            class="material-symbols-rounded text-[26px] text-[var(--md-sys-color-on-surface-variant)] group-hover:text-[var(--md-sys-color-on-primary-container)] transition-colors">add</span>
                    </div>
                    <div class="text-center">
                        <p class="font-bold text-sm text-[var(--md-sys-color-on-surface)]">افزودن مدرک دیگر</p>
                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] mt-0.5">مدارک جانبی یا
                            اختیاری</p>
                    </div>
                </button>
            </div>

            @php $customDocs = $presenter->customDocs($parsedAttachments); @endphp
            @if($customDocs->count() > 0)
                <div wire:key="profile-documents-custom-list" class="mt-6 pt-6 border-t border-[var(--md-sys-color-outline-variant)]/60">
                    <div class="flex items-center gap-2 mb-4">
                        <span
                            class="material-symbols-rounded text-[var(--md-sys-color-primary)] text-lg">folder_special</span>
                        <h3 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">مدارک دیگر</h3>
                        <x-ui.badge compact variant="info" class="font-bold">{{ convertToPersian($customDocs->count()) }}</x-ui.badge>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($customDocs as $doc)
                            <div
                                class="group relative overflow-hidden flex items-center justify-between p-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] transition-colors">
                                <x-ui.card-bar/>
                                <div class="flex items-center gap-3 overflow-hidden">
                                    <div
                                        class="w-9 h-9 flex-shrink-0 flex items-center justify-center rounded-xl bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
                                        <span class="material-symbols-rounded text-[18px]">description</span>
                                    </div>
                                    <div class="overflow-hidden">
                                        <p class="font-bold text-xs text-[var(--md-sys-color-on-surface)] truncate"
                                           title="{{ $doc['key'] }}">{{ $doc['key'] }}</p>
                                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] mt-0.5"
                                           dir="ltr">{{ $doc['uploadedTime'] }}</p>
                                    </div>
                                </div>
                                <a href="{{ $doc['url'] }}" target="_blank"
                                   class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-lg bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary)] hover:text-[var(--md-sys-color-on-primary)] transition-colors">
                                    <span class="material-symbols-rounded text-[16px]">download</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-ui.modals.action wire:model="customModalOpen" content-class="modal-docked" title="افزودن مدرک سفارشی"
                        action="showCustomUploadConfirmation" confirm-text="مرحله بعد" cancel-text="انصراف">
        <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 flex flex-col gap-4" dir="rtl">
            <x-ui.forms.input label="عنوان مدرک" name="form.customType" wire:model="form.customType"
                              hint="برای نمونه، گواهی دورهٔ آموزشی" mark/>

            <x-ui.forms.attach wire:model="form.customFile" input-id="profile-custom-file"
                               :multiple="false"
                               :accept="uploadMimes('pdf', 'photo', 'webp')"
                               mimes="PDF، JPG، PNG یا WebP"
                               label="انتخاب فایل مدرک" title="فایل مدرک را اینجا رها کنید"
                               :max-kb="config('uploads.document')"
                               :files="$form->customFile"
                               remove="removeCustomFile"
                               :preview="true"
                               :error="$errors->get('form.customFile')"/>
        </div>
    </x-ui.modals.action>

    <div wire:loading.delay wire:target="confirmUpload">
        <x-ui.loaders.bar/>
    </div>

</div>

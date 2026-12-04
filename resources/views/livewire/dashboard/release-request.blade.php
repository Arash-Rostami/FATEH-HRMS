<div class="contents" @open-release-request.window="$wire.open($event.detail?.type)">

    <button type="button" wire:click="open"
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium hover:bg-[var(--md-sys-color-surface-container-high)] transition-colors group">
        <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)] group-hover:scale-110 transition-transform">support</span>
        پشتیبانی و بازخورد
    </button>

    <x-ui.modals.action
        wire:model="show"
        wire:key="release-request-modal"
        title="پشتیبانی و بازخورد"
        action="submit"
        confirm-text="ثبت درخواست"
        cancel-text="انصراف"
        :readonly="$activeTab === 'history'"
    >
        <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 space-y-5" dir="rtl">

            <div class="flex justify-end -mb-2">
                <button type="button"
                        @click="$dispatch('open-modal', { name: 'release-request-legend' })"
                        title="راهنمای درخواست‌ها"
                        class="flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors">
                    <span class="material-symbols-rounded text-[16px]">help</span>
                    راهنما
                </button>
            </div>

            <x-ui.buttons.tab-selector
                :tabs="[
                    ['id' => 'submit', 'icon' => 'edit_note', 'label' => 'ثبت درخواست جدید'],
                    ['id' => 'history', 'icon' => 'history', 'label' => 'درخواست‌های من'],
                ]"
                :active-tab="$activeTab"
                :has-a11y="true"
                class="!mb-0"
            />

            @if($activeTab === 'submit')
                <div wire:key="release-request-tab-submit" class="mt-5 space-y-5">
                <div class="rounded-md border border-[var(--md-sys-color-outline-variant)]/50 bg-[var(--md-sys-color-surface-variant)]/25 p-4 space-y-3">
                    <span class="block text-right text-[11px] font-bold uppercase tracking-widest text-[var(--md-sys-color-on-surface-variant)]/70">نوع درخواست</span>

                    <nav role="group" aria-label="نوع درخواست" class="flex flex-wrap gap-2">
                        @foreach($this->types as $type)
                            <button type="button"
                                    wire:click="$set('form.type', '{{ $type->value }}')"
                                    aria-pressed="{{ $form->type === $type->value ? 'true' : 'false' }}"
                                    class="relative px-3.5 py-1.5 rounded-md text-xs font-bold transition-all duration-200 flex items-center gap-1.5 border
                        {{ $form->type === $type->value
                            ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] border-[var(--md-sys-color-primary)] shadow-[0_2px_10px_color-mix(in_srgb,var(--md-sys-color-primary)_35%,transparent)]'
                            : 'bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)] border-[var(--md-sys-color-outline-variant)]/60 hover:border-[var(--md-sys-color-primary)]/50 hover:text-[var(--md-sys-color-on-surface)]' }}">
                                <span class="material-symbols-rounded text-sm">{{ $type->getMaterialIcon() }}</span>
                                {{ $type->getLabel() }}
                            </button>
                        @endforeach
                    </nav>

                    @error('form.type')
                    <div id="form-type-error" wire:key="release-request-type-error" class="flex items-center gap-1.5 text-[11px] text-[var(--md-sys-color-error)]">
                        <span class="material-symbols-rounded text-sm">error</span>
                        <span>{{ $message }}</span>
                    </div>
                    @enderror
                </div>

                <x-ui.forms.input label="عنوان" name="form.title" wire:model="form.title" icon="title" mark />

                <x-ui.forms.textarea label="متن درخواست" name="form.body" wire:model="form.body" icon="notes" rows="5" mark />
                <p class="text-xs leading-5 text-[var(--md-sys-color-on-surface-variant)]">نام بخش را بنویسید. برای گزارش خطا، بگویید چه کاری انجام دادید و چه اتفاقی افتاد. برای پیشنهاد، توضیح دهید چه تغییری می‌خواهید.</p>

                <div>
                    <span class="block text-right text-[11px] font-bold uppercase tracking-widest text-[var(--md-sys-color-on-surface-variant)]/70 mb-2">پیوست (اختیاری)</span>

                    <input type="file" multiple wire:model="form.attachments"
                           class="w-full text-xs rounded-xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface)] p-2.5 file:ml-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-[var(--md-sys-color-primary-container)] file:text-[var(--md-sys-color-on-primary-container)] file:text-xs file:font-bold"
                    >

                    <p class="mt-1.5 text-xs text-[var(--md-sys-color-on-surface-variant)]">تا ۵ تصویر یا سند، هر فایل حداکثر ۱۰ مگابایت.</p>

                    <div wire:loading.delay wire:target="form.attachments">
                        <x-ui.loaders.bar/>
                    </div>

                    @if(!empty($form->attachments))
                        <ul wire:key="release-request-attachments" class="space-y-1.5 mt-2">
                            @foreach($form->attachments as $index => $file)
                                <li wire:key="release-request-attachment-{{ $index }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-[var(--md-sys-color-surface-container)] text-xs">
                                    <span class="flex items-center gap-1.5 text-[var(--md-sys-color-on-surface)] truncate">
                                        @if(str_starts_with($file->getMimeType() ?? '', 'image/'))
                                            <img src="{{ $file->temporaryUrl() }}" class="w-5 h-5 rounded object-cover flex-shrink-0" alt="">
                                        @else
                                            <span class="material-symbols-rounded text-sm">upload_file</span>
                                        @endif
                                        {{ $file->getClientOriginalName() }}
                                    </span>
                                    <button type="button" wire:click="removeAttachment({{ $index }})"
                                            aria-label="برداشتن پیوست" class="text-[var(--md-sys-color-error)] flex items-center justify-center">
                                        <span class="material-symbols-rounded text-sm">close</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @foreach(['attachments', 'attachments.*'] as $errorKey)
                        @error($errorKey)
                        <div wire:key="release-request-error-{{ $loop->index }}" class="flex items-center gap-1.5 text-[11px] text-[var(--md-sys-color-error)] mt-1.5">
                            <span class="material-symbols-rounded text-sm">error</span>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    @endforeach
                </div>
                </div>
            @else
                <div wire:key="release-request-tab-history" class="mt-5 space-y-5">
                <div class="space-y-2 max-h-[50vh] overflow-y-auto scrollbar-hover-reveal pr-1">
                    @forelse($this->myRequests as $item)
                        @php
                            $type = $this->presenter->typeMeta($item->type);
                            $stat = $this->presenter->statusMeta($item->status);
                        @endphp
                        <div wire:key="release-request-{{ $item->id }}"
                             class="rounded-md border border-[var(--md-sys-color-outline-variant)]/40 p-3 bg-[var(--md-sys-color-surface)]/70 hover:bg-[var(--md-sys-color-surface-variant)]/40 transition-colors">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold"
                                      style="background: color-mix(in srgb, {{ $type['color'] }} 15%, transparent); color: {{ $type['color'] }};">
                                    <span class="material-symbols-rounded text-xs">{{ $type['icon'] }}</span>
                                    {{ $type['label'] }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold"
                                      style="background: color-mix(in srgb, {{ $stat['color'] }} 15%, transparent); color: {{ $stat['color'] }};">
                                    <span class="material-symbols-rounded text-xs">{{ $stat['icon'] }}</span>
                                    {{ $stat['label'] }}
                                </span>
                            </div>
                            <p class="text-xs font-semibold text-[var(--md-sys-color-on-surface)] line-clamp-1" title="{{ $item->title }}">{{ $item->title }}</p>
                            <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] mt-1 line-clamp-2">{{ $item->body }}</p>

                            @if(!empty($item->attachments))
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    @foreach($item->attachments as $attachment)
                                        @php($isImage = $this->presenter->isImage($attachment['mime'] ?? null))
                                        @if($isImage)
                                            <a href="{{ asset('storage/' . $attachment['path']) }}" data-fancybox="release-request-{{ $item->id }}" data-caption="{{ $attachment['name'] ?? '' }}"
                                               class="block w-14 h-14 rounded-md overflow-hidden border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">
                                                <img src="{{ asset('storage/' . $attachment['path']) }}" alt="{{ $attachment['name'] ?? '' }}" loading="lazy" class="w-full h-full object-cover">
                                            </a>
                                        @else
                                            <a href="{{ asset('storage/' . $attachment['path']) }}" target="_blank"
                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[var(--md-sys-color-surface-container)] text-[10px] font-medium text-[var(--md-sys-color-primary)] hover:opacity-80 truncate max-w-[160px]">
                                                <span class="material-symbols-rounded text-xs">attach_file</span>
                                                {{ $attachment['name'] ?? basename($attachment['path']) }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if(filled($item->response))
                                <div data-response-box class="mt-1.5 rounded-lg border-r-2 px-3 py-2" style="border-color: {{ $stat['responseColor'] }}; background: color-mix(in srgb, {{ $stat['responseBg'] }} 30%, transparent);">
                                    <div class="flex items-center gap-1 text-[10px] font-bold mb-0.5" style="color: {{ $stat['responseColor'] }};">
                                        <span class="material-symbols-rounded text-xs">{{ $stat['responseIcon'] }}</span>
                                        پاسخ
                                    </div>
                                    <p class="text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface)]">{{ $item->response }}</p>
                                </div>
                            @endif

                            <span class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] mt-1.5 block">{{ toJalali($item->created_at, 'Y/m/d H:i') }}</span>
                        </div>
                    @empty
                        <div wire:key="release-request-empty" class="contents">
                            <x-ui.empty icon="inbox" title="درخواستی ثبت نشده" description="پس از ثبت درخواست، می‌توانید وضعیت آن و پاسخ مدیر سامانه را همین‌جا ببینید." variant="list" />
                        </div>
                    @endforelse
                </div>

                @if($this->myRequests->hasMorePages())
                    <div wire:key="release-request-load-more" class="flex justify-center pt-1">
                        <x-ui.buttons.load-more
                            action="loadMore"
                            text="موارد بیشتر"
                            loading-text="در حال دریافت..."
                            icon="expand_more"
                            class="font-medium text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface)] px-4 py-2 rounded-xl border border-[var(--md-sys-color-outline-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] hover:border-[var(--md-sys-color-primary)] text-xs shadow-sm hover:shadow-md"
                        />
                    </div>
                @endif
                </div>
            @endif

        </div>
    </x-ui.modals.action>

    <x-ui.modals.dialog name="release-request-legend" title="راهنمای درخواست‌ها">
        @include('livewire.dashboard.release-request.legend')
    </x-ui.modals.dialog>

</div>

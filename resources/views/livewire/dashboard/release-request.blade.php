@use('App\Enums\ReleaseRequestType')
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
        content-class="modal-docked"
        confirm-text="ثبت درخواست"
        cancel-text="انصراف"
        :readonly="$activeTab === 'history'"
    >
        @if($show)
        <div wire:key="release-request-modal-body" class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 space-y-5" dir="rtl">

            <div class="flex items-center justify-between gap-2"
                 x-data="{ uploading: false }"
                 x-on:attach-busy.window="if ($el.closest('.custom-modal')?.contains($event.target) || (!$event.detail.busy && $event.target === window)) uploading = $event.detail.busy">
                <div x-bind:inert="uploading" x-bind:class="uploading && 'opacity-60'">
                    <x-ui.buttons.tab-selector
                        :tabs="[
                            ['id' => 'submit', 'icon' => 'edit_note', 'label' => 'ثبت درخواست جدید'],
                            ['id' => 'history', 'icon' => 'history', 'label' => 'درخواست‌های من'],
                        ]"
                        :active-tab="$activeTab"
                        :has-a11y="true"
                        class="!mb-0"
                    />
                </div>
                <button type="button"
                        @click="$dispatch('open-modal', { name: 'release-request-legend' })"
                        title="راهنمای درخواست‌ها"
                        class="flex items-center justify-center w-8 h-8 shrink-0 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors">
                    <span class="material-symbols-rounded text-lg">help</span>
                </button>
            </div>

            @if($activeTab === 'submit')
                <div wire:key="release-request-tab-submit" class="mt-5 space-y-5">
                <x-ui.forms.input label="عنوان" name="form.title" wire:model="form.title" mark />

                <x-ui.forms.textarea label="متن درخواست" name="form.body" wire:model="form.body" rows="5" mark />
                <p class="text-xs leading-5 text-[var(--md-sys-color-on-surface-variant)]">نام بخش را بنویسید. برای گزارش خطا، بگویید چه کاری انجام دادید و چه اتفاقی افتاد. برای پیشنهاد، توضیح دهید چه تغییری می‌خواهید.</p>

                <x-ui.forms.radio label="نوع درخواست" name="form.type" wire:model="form.type" :options="ReleaseRequestType::options()"/>

                <div wire:loading.attr="inert" wire:target="submit">
                    <span class="block text-right text-[11px] font-bold uppercase tracking-widest text-[var(--md-sys-color-on-surface-variant)]/70 mb-2">پیوست (اختیاری)</span>

                    <x-ui.forms.attach wire:model="form.attachments"
                                       :accept="uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'text')"
                                       :max-kb="config('uploads.document')"
                                       :max-files="config('uploads.max_files.form')"
                                       mimes="PDF، Word، Excel، تصویر و Markdown"
                                       :files="$form->attachments"
                                       :error="collect([...$errors->get('form.attachments*'), ...$errors->get('attachments*')])->flatten()->all()"
                                       remove="removeAttachment"
                                       clear="$set('form.attachments', [])" />
                </div>
                </div>
            @else
                <div wire:key="release-request-tab-history" class="mt-5 space-y-5" x-data="{ headerDeclutter: false, headerDeclutterExit: false }">
                <div class="flex flex-wrap items-end gap-3">
                    <div style="flex: 2 1 220px; min-width: 0;">
                        <x-ui.forms.search name="releaseRequestSearch" model="search" placeholder="جستجو در عنوان و متن..." :maximizable="false"/>
                    </div>

                    <div style="flex: 1 1 150px; min-width: 0;">
                        <x-ui.forms.select label="نوع درخواست" name="typeFilter" wire:model.live="typeFilter" icon="category">
                            <option value="">همه انواع</option>
                            @foreach($this->types as $option)
                                <option value="{{ $option->value }}">{{ $option->getLabel() }}</option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    <div style="flex: 1 1 150px; min-width: 0;">
                        <x-ui.forms.select label="وضعیت" name="statusFilter" wire:model.live="statusFilter" icon="flag">
                            <option value="">همه وضعیت‌ها</option>
                            @foreach($this->presenter->statusOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>
                </div>

                @php($th = 'whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 font-bold')
                <div wire:key="release-request-skeleton" wire:loading.block wire:target="search,typeFilter,statusFilter,sortBy,resetSort,applyDateSpan,clearDateSpan" class="hidden">
                    <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="5" />
                </div>
                <x-ui.table wire:key="release-request-table" wire:loading.remove wire:target="search,typeFilter,statusFilter,sortBy,resetSort,applyDateSpan,clearDateSpan" cardClass="relative min-h-[300px] overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm" tableClass="release-request-table min-w-full w-full border-separate border-spacing-0 text-sm">
                    <x-slot:head>
                        <tr>
                            <th data-col="type" class="{{ $th }} text-start hidden sm:table-cell">
                                <x-ui.table.sort-label column="type" :sort="$sort" :sortDir="$sortDir">نوع</x-ui.table.sort-label>
                            </th>
                            <th class="{{ $th }} text-start">
                                <x-ui.table.sort-label column="title" :sort="$sort" :sortDir="$sortDir">عنوان</x-ui.table.sort-label>
                            </th>
                            <th data-col="status" class="{{ $th }} text-center">
                                <x-ui.table.sort-label column="status" :sort="$sort" :sortDir="$sortDir">وضعیت</x-ui.table.sort-label>
                            </th>
                            <th data-col="date" class="{{ $th }} text-start hidden md:table-cell">
                                <x-ui.table.sort-label column="created" :sort="$sort" :sortDir="$sortDir">تاریخ</x-ui.table.sort-label>
                            </th>
                            <th data-col="attachments" class="{{ $th }} text-start hidden md:table-cell">پیوست‌ها</th>
                            <th class="{{ $th }} text-start">
                                <div class="flex items-center justify-between gap-2">
                                    <span>پاسخ</span>
                                    <x-ui.table.tools :maximize="false" :collapse="false" class="!w-auto" wire:key="release-request-table-tools">
                                        <x-ui.table.density-toggle/>
                                        <x-ui.table.sort-popover :options="$this->presenter->sortOptions()" :sort="$sort" :sortDir="$sortDir" :isDefault="$this->presenter->sortIsDefault($sort, $sortDir)"/>
                                        <x-ui.table.col-toggle scope="release-request" :columns="$this->presenter->columns()"/>
                                        <x-ui.forms.date-span-popover :active="$this->dateSpanActive()" :currentBasis="$dateBasis" zClass="z-[110]"/>
                                    </x-ui.table.tools>
                                </div>
                            </th>
                        </tr>
                    </x-slot:head>

                    @forelse($this->myRequests as $item)
                        @php($type = $this->presenter->typeMeta($item->type))
                        @php($stat = $this->presenter->statusMeta($item->status))
                        @php($td = 'border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 align-top')
                        <tr wire:key="release-request-{{ $item->id }}" class="group transition-colors duration-200 hover:bg-[var(--md-sys-color-surface-container-low)]">
                            <td data-col="type" class="{{ $td }} hidden sm:table-cell whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold"
                                      style="background: color-mix(in srgb, {{ $type['color'] }} 15%, transparent); color: {{ $type['color'] }};">
                                    <span class="material-symbols-rounded text-xs">{{ $type['icon'] }}</span>
                                    {{ $type['label'] }}
                                </span>
                            </td>

                            <td class="{{ $td }} text-start min-w-[200px] max-w-[280px]">
                                <span class="block truncate text-[13px] font-medium text-[var(--md-sys-color-on-surface)]" title="{{ $item->title }}">{{ $item->title }}</span>
                                <span class="mt-0.5 block text-[10px] font-bold sm:hidden" style="color: {{ $type['color'] }};">{{ $type['label'] }}</span>
                                <p class="mt-1 text-[11px] text-[var(--md-sys-color-on-surface-variant)] line-clamp-2">{{ $item->body }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-[var(--md-sys-color-on-surface-variant)] md:hidden">
                                    <span dir="ltr">{{ toJalali($item->created_at, 'Y/m/d H:i') }}</span>
                                    @if(!empty($item->attachments))
                                        @foreach($item->attachments as $attachment)
                                            <a wire:key="release-request-mobile-attachment-{{ $loop->index }}" href="{{ asset('storage/' . $attachment['path']) }}" target="_blank"
                                               class="inline-flex items-center gap-0.5 max-w-[140px] truncate font-medium text-[var(--md-sys-color-primary)]">
                                                <span class="material-symbols-rounded text-xs">attach_file</span>
                                                {{ $attachment['name'] ?? basename($attachment['path']) }}
                                            </a>
                                        @endforeach
                                    @endif
                                </div>
                            </td>

                            <td data-col="status" class="{{ $td }} text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold"
                                      style="background: color-mix(in srgb, {{ $stat['color'] }} 15%, transparent); color: {{ $stat['color'] }};">
                                    <span class="material-symbols-rounded text-xs">{{ $stat['icon'] }}</span>
                                    {{ $stat['label'] }}
                                </span>
                            </td>

                            <td data-col="date" class="{{ $td }} hidden md:table-cell whitespace-nowrap text-right text-[13px] text-[var(--md-sys-color-on-surface-variant)]" dir="ltr">
                                {{ toJalali($item->created_at, 'Y/m/d H:i') }}
                            </td>

                            <td data-col="attachments" class="{{ $td }} hidden md:table-cell">
                                @if(!empty($item->attachments))
                                    <div wire:key="release-request-attachments" class="flex flex-wrap gap-1.5">
                                        @foreach($item->attachments as $attachment)
                                            @php($isImage = $this->presenter->isImage($attachment['mime'] ?? null))
                                            @if($isImage)
                                                <a href="{{ asset('storage/' . $attachment['path']) }}" data-fancybox="release-request-{{ $item->id }}" data-caption="{{ $attachment['name'] ?? '' }}"
                                                   class="block w-14 h-14 rounded-lg overflow-hidden bg-[var(--md-sys-color-surface-container-highest)]">
                                                    <img src="{{ asset('storage/' . $attachment['path']) }}" alt="{{ $attachment['name'] ?? '' }}" loading="lazy" class="w-full h-full object-cover">
                                                </a>
                                            @else
                                                <a href="{{ asset('storage/' . $attachment['path']) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-surface-container)] text-[10px] font-medium text-[var(--md-sys-color-primary)] hover:opacity-80 truncate max-w-[160px]">
                                                    <span class="material-symbols-rounded text-xs">attach_file</span>
                                                    {{ $attachment['name'] ?? basename($attachment['path']) }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <span wire:key="release-request-attachments-none" class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] opacity-60">—</span>
                                @endif
                            </td>

                            <td class="{{ $td }} text-start min-w-[200px] max-w-[320px]">
                                @if(filled($item->response))
                                    <div wire:key="release-request-response" data-response-box class="rounded-lg border-r-2 px-3 py-2" style="border-color: {{ $stat['responseColor'] }}; background: color-mix(in srgb, {{ $stat['responseBg'] }} 30%, transparent);">
                                        <div class="flex items-center gap-1 text-[10px] font-bold mb-0.5" style="color: {{ $stat['responseColor'] }};">
                                            <span class="material-symbols-rounded text-xs">{{ $stat['responseIcon'] }}</span>
                                            پاسخ
                                        </div>
                                        <p class="text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface)]">{{ $item->response }}</p>
                                    </div>
                                @else
                                    <span wire:key="release-request-response-none" class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] opacity-60">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr wire:key="release-request-empty-row">
                            <td colspan="6" class="py-8">
                                @if($this->filtersActive())
                                    <div wire:key="release-request-empty-filtered" class="contents">
                                        <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="جستجو یا فیلترهای فعال را بررسی کنید." variant="filtered" />
                                    </div>
                                @else
                                    <div wire:key="release-request-empty" class="contents">
                                        <x-ui.empty icon="inbox" title="درخواستی ثبت نشده" description="پس از ثبت درخواست، می‌توانید وضعیت آن و پاسخ مدیر سامانه را همین‌جا ببینید." variant="list" />
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </x-ui.table>

                @if($this->myRequests->hasMorePages())
                    @if($perPage < 100)
                        <x-ui.buttons.load-more page wire:key="release-request-load-more" action="loadMore" />
                    @else
                        <p wire:key="release-request-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">برای دیدن بقیهٔ درخواست‌ها، جستجو یا فیلترها را محدودتر کنید.</p>
                    @endif
                @endif
                </div>
            @endif

        </div>
        @endif
    </x-ui.modals.action>

    @if($show)
        <div wire:key="release-request-legend-dialog" class="contents">
            <x-ui.modals.dialog name="release-request-legend" title="راهنمای درخواست‌ها">
                @include('livewire.dashboard.release-request.legend')
            </x-ui.modals.dialog>
        </div>
    @endif

</div>

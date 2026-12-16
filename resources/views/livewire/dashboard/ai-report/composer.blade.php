@php
    $quota = $this->quota;
    $generatingElsewhere = $this->hasGenerating;
    [
        'exhausted' => $exhausted, 'inactive' => $inactive, 'refining' => $refining,
        'blockLabel' => $blockLabel, 'sectionRefine' => $sectionRefine, 'busy' => $busy,
        'canSubmit' => $canSubmit, 'quotaPct' => $quotaPct, 'quotaLeft' => $quotaLeft,
        'quotaTone' => $quotaTone, 'rules' => $rules,
    ] = $presenter->composerState($report, $owner, $quota, $generatingElsewhere, $this->form->block, $limits);
@endphp

<div wire:key="ai-report-composer" id="ai-report-composer" x-data="aiReportComposer" x-cloak
     data-open="{{ $report === null ? '1' : '0' }}" data-can-submit="{{ $canSubmit ? '1' : '0' }}"
     data-action="{{ $refining ? 'refine' : 'generate' }}" data-max="{{ (int) config('ai.report.prompt.max') }}"
     x-on:ai-report-open.window="open = true; $nextTick(() => $el.querySelector('textarea')?.focus())"
     x-on:attach-dead="open = true"
     x-on:attach-busy="uploading = $event.detail.busy"
     class="flex flex-col gap-3 p-4 rounded-2xl bg-[var(--md-sys-color-surface)] print:hidden shadow-sm">
    <x-ui.quota-meter wire:key="ai-report-quota-usage" class="print:hidden"
        label="سهمیهٔ امروز" aria="سهمیهٔ امروز" bar-key="ai-report-quota-bar" warn-key="ai-report-quota-left"
        :used="$quota['used']" :cap="$quota['cap']" :pct="$quotaPct" :tone="$quotaTone"
        :warn="! $exhausted && $quotaPct >= 80 ? 'فقط '.convertToPersian((string) $quotaLeft).' بار دیگر امروز می‌توانید گزارش بسازید یا اصلاح کنید.' : null" />
    <div wire:key="ai-report-rules" x-data="{ open: false }" class="print:hidden">
        <x-ui.buttons.form variant="ghost" icon="rule" x-on:click="open = !open" x-bind:aria-expanded="open" size="sm">
            محدودیت‌ها و نکته‌های مهم
            <x-ui.badge class="!px-1.5 !py-0 !text-[10px]">{{ convertToPersian((string) count($rules)) }}</x-ui.badge>
            <span class="material-symbols-rounded text-[16px] transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
        </x-ui.buttons.form>

        <div x-show="open" x-collapse x-cloak class="mt-2 flex flex-col gap-2 rounded-xl bg-[var(--md-sys-color-surface-container-low)] p-3">
            @foreach($rules as $group => $text)
                <div wire:key="ai-report-rule-{{ $loop->index }}" class="flex items-start gap-1.5">
                    <span class="w-16 shrink-0 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)]">{{ $group }}</span>
                    <p class="text-[11px] leading-6 text-[var(--md-sys-color-on-surface)]">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
    <div class="flex items-center justify-between print:hidden">
        <span wire:key="ai-report-composer-title" class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ $refining ? 'اصلاح گزارش' : 'ساخت گزارش' }}</span>
        <x-ui.buttons.form variant="ghost" size="sm-icon" wire:key="ai-report-composer-toggle" @click="toggle()" x-bind:aria-expanded="open"
                aria-label="باز و بسته کردن فرم درخواست" title="باز یا بسته‌کردن فرم درخواست">
            <span class="material-symbols-rounded text-lg" x-text="open ? 'expand_less' : 'expand_more'">expand_more</span>
        </x-ui.buttons.form>
    </div>
    <div x-show="open" class="flex flex-col gap-3">
    @if($inactive)
        <div wire:key="ai-report-inactive-composer" class="contents">
            <x-ui.notice-card icon="visibility_off" :actions="[['label' => 'فعال‌سازی دوباره', 'onClick' => '$wire.toggleActive()', 'variant' => 'secondary']]">
                <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">این گزارش غیرفعال است.</p>
                <p class="text-[11px] leading-6 mt-1 text-[var(--md-sys-color-on-surface-variant)]">برای اصلاح این گزارش، ابتدا آن را دوباره فعال کنید. برای ساخت گزارشی جدا، دکمهٔ «گزارش جدید» بالای صفحه را بزنید.</p>
            </x-ui.notice-card>
        </div>
    @else
    <div wire:key="ai-report-composer-form" class="contents">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <x-ui.forms.select label="نوع گزارش" name="form.type" wire:model="form.type" icon="category" :disabled="$sectionRefine">
            @foreach(config('ai.report.types') as $key => $type)
                <option value="{{ $key }}">{{ $type['label'] }}</option>
            @endforeach
        </x-ui.forms.select>
        <x-ui.forms.select label="میزان توضیحات گزارش" name="form.length" wire:model="form.length" icon="straighten" :disabled="$sectionRefine">
            @foreach(config('ai.report.lengths') as $key => $length)
                <option value="{{ $key }}">{{ $length['label'] }}</option>
            @endforeach
        </x-ui.forms.select>
        <x-ui.forms.select label="گروه مخاطب گزارش" name="form.audience" wire:model="form.audience" icon="groups">
            @foreach(config('ai.report.audiences') as $key => $audience)
                <option value="{{ $key }}">{{ $audience['label'] }}</option>
            @endforeach
        </x-ui.forms.select>
    </div>
    <p class="max-md:hidden text-[10.5px] leading-5 text-[var(--md-sys-color-on-surface-variant)]">نوع گزارش، قالب آن را مشخص می‌کند. برای متن کوتاه‌تر یا مفصل‌تر، «میزان توضیحات» را تغییر دهید. گروه مخاطب، شیوهٔ نوشتن را مشخص می‌کند. برای دادن دسترسی به همکاران، از «اشتراک‌گذاری با همکاران» استفاده کنید.</p>
    @if($sectionRefine)
        <p wire:key="ai-report-section-refine-hint" class="max-md:hidden text-[10.5px] text-[var(--md-sys-color-on-surface-variant)]">در اصلاح یک بخش، نوع و میزان توضیحات گزارش تغییر نمی‌کند؛ فقط گروه مخاطب و درخواست شما برای همان بخش در نظر گرفته می‌شود.</p>
    @endif
    @php($originalPrompt =$refining ? $presenter->originalPrompt($report) : null)
    @if($originalPrompt !== null)
        <p wire:key="ai-report-original-prompt" class="text-[10.5px] leading-5 text-[var(--md-sys-color-on-surface-variant)]" dir="auto">{{ $originalPrompt['trimmed'] ? 'قدیمی‌ترین درخواست نگه‌داشته‌شده' : 'درخواست اولیه' }}: {{ $originalPrompt['text'] }}</p>
    @endif
    <x-ui.forms.textarea :label="$refining ? 'چه چیزی تغییر کند؟' : 'درخواست گزارش'" name="form.prompt" wire:model="form.prompt" dir="auto" mark
                         :rows="4" :maximizable="true" icon="edit" :maxlength="(int) config('ai.report.prompt.max')"
                         x-on:input="count($event)"
                         x-on:keydown.ctrl.enter.prevent="submit()"
                         x-on:keydown.meta.enter.prevent="submit()"/>
    <p wire:key="ai-report-prompt-hint" class="max-md:hidden text-[10.5px] leading-5 text-[var(--md-sys-color-on-surface-variant)]">موضوع، بازهٔ زمانی و نتیجهٔ موردنظر را بنویسید. مثلاً «فروش مهر را از فایل پیوست خلاصه کن و با شهریور مقایسه کن». اطلاعات لازم را در متن یا پیوست بیاورید. طول درخواست باید {{ $limits['prompt_min'] }} تا {{ $limits['prompt_max'] }} کاراکتر باشد.</p>
    <p wire:key="ai-report-prompt-count" class="text-[10.5px] text-[var(--md-sys-color-on-surface-variant)]"><span class="tabular-nums" x-text="faCount()">{{ convertToPersian(mb_strlen((string) ($this->form->prompt ?? ''))) }}</span> / {{ $limits['prompt_max'] }} کاراکتر</p>
    @if($refining)
        <p wire:key="ai-report-refine-hint" class="max-md:hidden text-[10.5px] leading-5 text-[var(--md-sys-color-on-surface-variant)]">فقط تغییر دلخواه را بنویسید. مثلاً «جمع‌بندی را کوتاه‌تر کن». اگر اصلاح به فایل قبلی نیاز دارد، آن را دوباره پیوست کنید. هر اصلاح با هوش مصنوعی یک نوبت از سهمیهٔ امروز مصرف می‌کند.</p>
    @endif
    @if($blockLabel !== null)
        <div wire:key="ai-report-block-chip" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
            <span class="flex items-center gap-1.5 min-w-0 text-[11px] font-bold">
                <span class="material-symbols-rounded text-[14px]">crop</span>
                <span class="truncate">فقط «{{ $blockLabel }}» اصلاح می‌شود</span>
            </span>
            <x-ui.buttons.form variant="ghost" size="sm-icon" wire:click="clearBlock" title="بازگشت به اصلاح کل گزارش" aria-label="بازگشت به اصلاح کل گزارش" >
                <span class="material-symbols-rounded text-[15px]">close</span>
            </x-ui.buttons.form>
        </div>
    @endif

    <x-ui.notice-card icon="shield" class="max-md:hidden">
        <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">متن درخواست و فایل‌ها برای ساخت گزارش به سرویس هوش مصنوعی خارج از سامانه فرستاده می‌شوند. اطلاعات محرمانه را در متن ننویسید و در فایل‌ها هم قرار ندهید.</p>
    </x-ui.notice-card>

    @php($fileErrors = collect($errors->get('form.files*'))->flatten()->all())
    <div wire:key="ai-report-attach-accordion" x-data="{ open: {{ count($this->form->files) || $fileErrors ? 'true' : 'false' }}, dead: false }" x-on:attach-busy="if ($event.detail.busy) open = true; else dead = false" x-on:attach-dead="open = true; dead = true" class="rounded-2xl bg-[var(--md-sys-color-surface)] w-full overflow-hidden shadow-sm">
        <button type="button" @click="if (!dead) open = !open" :aria-expanded="open" class="w-full flex items-center justify-between gap-2 px-4 py-3 text-right hover:bg-[var(--md-sys-color-surface-variant)]/30 transition-colors">
            <span class="flex flex-col gap-0.5">
                <span class="flex items-center gap-2 text-sm font-bold text-[var(--md-sys-color-on-surface)]"><span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">attach_file</span>پیوست فایل (اختیاری)@if(count($this->form->files)) <span class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">· {{ convertToPersian((string) count($this->form->files)) }} فایل</span>@endif</span>
                <span class="text-xs text-[var(--md-sys-color-on-surface-variant)]">PDF، تصویر، Word، Excel، CSV، متن و Markdown</span>
            </span>
            <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
        </button>
        @if($fileErrors)<span wire:key="ai-report-attach-open" x-init="open = true" class="hidden"></span>@endif
        <div x-show="open" x-collapse x-cloak style="display:none" class="flex flex-col gap-3 px-4 pb-4 pt-3 border-t border-[var(--md-sys-color-outline-variant)]/60">
            <x-ui.forms.attach wire:model="form.files" input-id="ai-report-files"
                               :accept="config('ai.report.upload.mimes')"
                               :max-kb="config('ai.report.upload.per_file_kb')"
                               :total-kb="config('ai.report.upload.total_kb')"
                               :max-files="config('ai.report.upload.max_files')"
                               mimes="PDF، تصویر، Word، Excel، CSV، متن و Markdown"
                               :guide="['هر PDF یا تصویر تا ' . $limits['inline_mb'] . ' مگابایت و مجموع آن‌ها تا ' . $limits['inline_total_mb'] . ' مگابایت']"
                               :files="$this->form->files"
                               :error="$fileErrors"
                               remove="removeUpload('form.files', '{key}')"
                               clear="$set('form.files', [])" />
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2">
        @if($refining)
            <div wire:key="ai-report-composer-refine" class="contents">
                <x-ui.buttons.form wire:click="refine" loading="generate,refine" loadingText="در حال اصلاح…" variant="ai"
                    x-bind:disabled="uploading || {{ $exhausted || $generatingElsewhere ? 'true' : 'false' }}"><span x-text="uploading ? 'در حال بارگذاری فایل…' : 'ویرایش هوشمند'">ویرایش هوشمند</span></x-ui.buttons.form>
            </div>
        @else
            <div wire:key="ai-report-composer-generate" class="contents">
                <x-ui.buttons.form wire:click="generate" loading="generate,refine" loadingText="در حال ساخت…" variant="ai"
                    x-bind:disabled="uploading || {{ $exhausted || $busy || $generatingElsewhere ? 'true' : 'false' }}"><span x-text="uploading ? 'در حال بارگذاری فایل…' : 'ساخت هوشمند'">ساخت هوشمند</span></x-ui.buttons.form>
            </div>
        @endif
    </div>

    @if($generatingElsewhere)
        <div wire:key="ai-report-busy-elsewhere">
            <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">یک گزارش در حال تولید است؛ تا آماده شدن آن، گزارش تازه‌ای ساخته نمی‌شود.</p>
        </div>
    @endif

    @if($exhausted)
        <div wire:key="ai-report-quota-exhausted">
            <x-ui.notice-card icon="error">
                <p class="text-xs font-bold text-[var(--md-sys-color-error)]">سهمیهٔ امروز شما به پایان رسیده است.</p>
                <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">از فردا دوباره می‌توانید با هوش مصنوعی گزارش بسازید یا اصلاح کنید. مشاهده، ویرایش دستی و چاپ گزارش‌های موجود سهمیه مصرف نمی‌کنند.</p>
            </x-ui.notice-card>
        </div>
    @endif
    </div>
    @endif
    </div>
</div>

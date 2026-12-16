@php
    $closing = $presenter->closingState($this->ticket, $this->canSetEffectiveness);
    [
        'effectiveness' => $effectiveness, 'score' => $score, 'isRequester' => $isRequester, 'comment' => $comment,
        'effectLabels' => $effectLabels, 'showEffectiveness' => $showEffectiveness, 'showRating' => $showRating,
    ] = $closing;
    $labelClass = 'shrink-0 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1';
@endphp

@if($showEffectiveness || $showRating)
    <div wire:key="ths-workspace-outcome"
         class="flex max-[359px]:flex-wrap items-center gap-x-3 gap-y-2 px-4 sm:px-5 py-2.5 bg-[var(--md-sys-color-surface)]">
        @if($showEffectiveness)
            <div wire:key="ths-workspace-effectiveness" class="flex-1 min-w-0 flex items-center gap-2 max-[359px]:w-full">
                <span class="{{ $labelClass }}">
                    <span class="material-symbols-rounded text-[14px]">insights</span>
                    اثربخشی
                </span>
                @if($this->canSetEffectiveness)
                    <div wire:key="ths-workspace-effect-form" class="min-w-0 flex items-center gap-1 overflow-x-auto scrollbar-hide" role="radiogroup" aria-label="اثربخشی؛ میزان مفید بودن نتیجهٔ رسیدگی" title="نتیجهٔ رسیدگی چقدر مفید بود؟ اختیاری؛ فوراً ثبت می‌شود">
                        @foreach($effectLabels as $value => $label)
                            <x-ui.buttons.form type="button" variant="none" size="sm" wire:click="setEffectiveness('{{ $value }}')" loading="setEffectiveness('{{ $value }}')"
                                    role="radio" :aria-checked="$effectiveness === (string) $value ? 'true' : 'false'" :title="$label"
                                    @class([
                                        'shrink-0 whitespace-nowrap',
                                        'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' => $effectiveness === (string) $value,
                                        'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)] bg-[var(--md-sys-color-surface-container-highest)]' => $effectiveness !== (string) $value,
                                    ])>
                                {{ $label }}
                            </x-ui.buttons.form>
                        @endforeach
                    </div>
                @elseif($effectiveness)
                    <p wire:key="ths-workspace-effect-set" class="min-w-0 truncate text-xs font-bold text-[var(--md-sys-color-on-surface)]" dir="auto">
                        {{ $closing['effectSummary'] }}
                    </p>
                @else
                    <p wire:key="ths-workspace-effect-none" class="min-w-0 truncate text-[11px] italic opacity-70 text-[var(--md-sys-color-on-surface-variant)]">هنوز ثبت نشده است.</p>
                @endif
            </div>
        @endif

        @if($showEffectiveness && $showRating)
            <span wire:key="ths-workspace-outcome-sep" class="max-[359px]:hidden w-px self-stretch bg-[var(--md-sys-color-surface-container-highest)]" aria-hidden="true"></span>
        @endif

        @if($showRating)
            <div wire:key="ths-modal-rating" class="flex-1 min-w-0 flex items-center gap-2 max-[359px]:w-full">
                <span class="{{ $labelClass }}">
                    <span class="material-symbols-rounded text-[14px]">star_rate</span>
                    {{ $isRequester ? 'رضایت شما' : 'رضایت درخواست‌دهنده' }}
                </span>
                @if($score > 0)
                    <span wire:key="ths-rating-stars" class="inline-flex gap-0.5 shrink-0" dir="ltr" aria-label="امتیاز {{ convertToPersian($score) }} از ۵">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="material-symbols-rounded text-[16px] {{ $score >= $i ? 'text-[var(--md-sys-color-warning)] font-variation-fill' : 'text-[var(--md-sys-color-outline-variant)]/50' }}">star</span>
                        @endfor
                    </span>
                    <span class="shrink-0 text-xs font-bold text-[var(--md-sys-color-on-surface)] tabular-nums">{{ convertToPersian($score) }}/۵</span>
                    @if($comment)
                        <span wire:key="ths-modal-rating-comment" class="min-w-0 truncate text-[11px] italic text-[var(--md-sys-color-on-surface-variant)]" title="{{ $comment }}">«{{ $comment }}»</span>
                    @endif
                @else
                    <span wire:key="ths-rating-pending" class="min-w-0 truncate text-[11px] italic opacity-70 text-[var(--md-sys-color-on-surface-variant)]">برای ثبت رضایت، زبانهٔ «ارزیابی» را باز کنید.</span>
                @endif
            </div>
        @endif

        @if(! $embedded && $this->canClose && $this->ticket->status !== 'closed')
            <x-ui.buttons.form wire:key="ths-close-ticket" type="button" variant="tonal" loading="closeTicket" icon="task_alt"
                    x-on:click="if (!window.attachBusy) { {{ confirmDialog('closeTicket', 'بستن تیکت', 'پس از بستن، امکان باز کردن دوباره یا ارسال پاسخ وجود ندارد. تیکت را می‌بندید؟') }} }"
                    class="shrink-0 max-[359px]:w-full max-sm:min-h-[44px]">
                بستن تیکت
            </x-ui.buttons.form>
        @endif
    </div>
@endif

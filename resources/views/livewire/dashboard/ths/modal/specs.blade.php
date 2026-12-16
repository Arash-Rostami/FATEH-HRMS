@php
    [
        'deptCode' => $deptCode, 'deadlineChip' => $deadlineChip, 'ring' => $ring,
        'timeline' => $timeline, 'isRequester' => $isRequester, 'files' => $files, 'score' => $score,
    ] = $presenter->infoState($info);
    $headingClass = 'text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]';
    $labelClass = 'block text-[10px] text-[var(--md-sys-color-on-surface-variant)]';
    $valueClass = 'mt-0.5 flex items-center gap-1.5 min-w-0 text-xs font-bold text-[var(--md-sys-color-on-surface)]';
    $mutedClass = 'mt-0.5 inline-flex items-center gap-1 text-[11px] italic text-[var(--md-sys-color-on-surface-variant)]';
    $withFiles ??= false;
@endphp

<div class="flex flex-col gap-2.5">
    <p class="{{ $headingClass }}">درباره این تیکت</p>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-3">
        <div class="min-w-0">
            <span class="{{ $labelClass }}">مسئول رسیدگی</span>
            @if(!empty($info['assignee']))
                <div wire:key="ths-info-assignee" class="{{ $valueClass }}">
                    <x-ui.avatar :existingImage="$info['assignee_avatar']" :alt="$info['assignee']['name']" size="xs"/>
                    <span class="truncate">{{ $info['assignee']['name'] }}</span>
                </div>
            @else
                <span wire:key="ths-info-unassigned" class="{{ $mutedClass }}">
                    <span class="material-symbols-rounded text-[12px]">hourglass_empty</span> در انتظار تخصیص
                </span>
            @endif
        </div>

        <div class="min-w-0">
            <span class="{{ $labelClass }}">درخواست‌دهنده</span>
            <div class="{{ $valueClass }}">
                @if(!empty($info['requester_avatar']))
                    <x-ui.avatar :existingImage="$info['requester_avatar']" :alt="$info['requester']['name'] ?? ''" size="xs"/>
                @endif
                <span class="truncate">{{ $isRequester ? 'شما' : ($info['requester']['name'] ?? '—') }}</span>
            </div>
        </div>

        <div class="min-w-0 col-span-2 sm:col-span-1">
            <span class="{{ $labelClass }}">واحد مربوطه</span>
            <p class="{{ $valueClass }}"><span class="truncate">{{ $presenter->departmentLabel($deptCode) }}</span></p>
        </div>

        <div class="min-w-0 col-span-2 sm:col-span-1">
            <span class="{{ $labelClass }}">موضوع درخواست</span>
            <p class="{{ $valueClass }}">
                <span class="material-symbols-rounded text-[16px] shrink-0 text-[var(--md-sys-color-primary)]" aria-hidden="true">{{ $presenter->requestAreaIcon($info['request_area'] ?? null, $deptCode) }}</span>
                <span class="truncate">{{ $presenter->requestTypeLabel($info['request_type'] ?? null, $deptCode) }} · {{ $presenter->requestAreaLabel($info['request_type'] ?? null, $info['request_area'] ?? null, $deptCode) }}</span>
            </p>
        </div>

        <div class="min-w-0">
            <span class="{{ $labelClass }}">تاریخ ثبت</span>
            <p class="{{ $valueClass }}" title="{{ toJalali($info['created_at']) }}">{{ toJalali($info['created_at'], 'j F Y') }}</p>
        </div>

        <div class="min-w-0">
            <span class="{{ $labelClass }}">تاریخ بسته شدن</span>
            @if($info['completion_date'])
                <p wire:key="ths-modal-completion" class="{{ $valueClass }}" title="{{ toJalali($info['completion_date']) }}">{{ toJalali($info['completion_date'], 'j F Y') }}</p>
            @else
                <span wire:key="ths-modal-completion-none" class="{{ $mutedClass }}">—</span>
            @endif
        </div>

        <div class="col-span-2 flex items-center gap-3 min-w-0">
            <div class="min-w-0 flex-1">
                <span class="{{ $labelClass }}">مهلت پاسخ</span>
                @if($deadlineChip)
                    <span wire:key="ths-info-deadline" class="mt-0.5 inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $deadlineChip['classes'] }}">
                        <span class="material-symbols-rounded text-[12px]">{{ $deadlineChip['icon'] }}</span>
                        {{ $deadlineChip['text'] }}
                    </span>
                @else
                    <span wire:key="ths-info-no-deadline" class="{{ $mutedClass }}">{{ !empty($info['completion_deadline']) ? toJalali($info['completion_deadline'], 'j F Y') : 'بدون مهلت' }}</span>
                @endif
            </div>
            @if($ring)
                <x-ui.decor.progress-ring wire:key="ths-info-ring" :percent="$ring['percent']" :label="$ring['label']" :color="$ring['color']" title="سهم زمان مصرف‌شده از مهلت"/>
            @endif
        </div>
    </div>
</div>

<div class="flex flex-col gap-2.5">
    <p class="{{ $headingClass }}">سرعت رسیدگی و پیوست‌ها</p>

    <div wire:key="ths-modal-strip" class="flex flex-wrap items-center gap-x-3 gap-y-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)] [&>*+*]:ps-3 [&>*+*]:border-s [&>*+*]:border-[var(--md-sys-color-outline-variant)]/60">
        <span class="flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]">history</span>
            <span class="truncate">{{ $timeline['opened'] ?? '' }}</span>
        </span>
        @if(!empty($timeline['assignee']))
            <span wire:key="ths-modal-strip-assignee" class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]">person</span>
                <span class="truncate">{{ $timeline['assignee'] }}</span>
            </span>
        @endif
        <span class="flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]">chat_bubble</span>
            <span class="truncate">{{ $timeline['response'] ?? '' }}</span>
        </span>
        @if(!empty($timeline['typical']))
            <span wire:key="ths-modal-strip-typical" class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]">schedule</span>
                <span class="truncate">{{ $timeline['typical'] }}</span>
            </span>
        @endif
        <span class="inline-flex items-center gap-1.5 font-bold">
            <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]" aria-hidden="true">forum</span>
            {{ convertToPersian((int) ($info['replies_count'] ?? 0)) }} پاسخ
        </span>
        <span class="inline-flex items-center gap-1.5 font-bold">
            <span class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-primary)]" aria-hidden="true">attach_file</span>
            {{ convertToPersian(count($files)) }} پیوست
        </span>
        @if($score > 0)
            <span wire:key="ths-info-rating" class="inline-flex items-center gap-1.5 font-bold">
                {{ $isRequester ? 'ارزیابی شما' : 'ارزیابی درخواست‌دهنده' }}
                <span class="inline-flex gap-0.5" dir="ltr" aria-label="امتیاز {{ convertToPersian($score) }} از ۵">
                    @for($i = 1; $i <= 5; $i++)
                        <span class="material-symbols-rounded text-[16px] {{ $score >= $i ? 'text-[var(--md-sys-color-warning)] font-variation-fill' : 'text-[var(--md-sys-color-outline-variant)]/60' }}">star</span>
                    @endfor
                </span>
            </span>
        @endif
    </div>

    @if($withFiles && $files)
        <div wire:key="ths-info-files" class="flex flex-wrap gap-1.5">
            @foreach($files as $file)
                @php
                    $name = $presenter->fileName($file);
                    $isImage = $presenter->isImagePath($file['file'] ?? null);
                @endphp
                <a wire:key="ths-info-file-{{ $file['group'] }}-{{ $loop->index }}"
                   href="{{ $file['file_url'] }}"
                   @if($isImage) data-fancybox="ticket-{{ $info['id'] }}-info-files" data-caption="{{ $name }}" @else target="_blank" @endif
                   title="{{ $name }} · {{ $file['by'] }}"
                   class="inline-flex items-center gap-1.5 max-w-full px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap text-[var(--md-sys-color-on-surface)] bg-[var(--md-sys-color-surface-container-highest)] transition-colors hover:bg-[var(--md-sys-color-primary-container)]">
                    @if($isImage)
                        <img src="{{ $file['file_url'] }}" alt="{{ $name }}" loading="lazy" class="h-4 w-4 shrink-0 rounded object-cover">
                    @else
                        <span class="material-symbols-rounded text-[14px] shrink-0" aria-hidden="true">description</span>
                    @endif
                    <span class="truncate max-w-[160px]" dir="auto">{{ $name }}</span>
                    <span class="text-[10px] font-normal text-[var(--md-sys-color-on-surface-variant)]">{{ $file['by'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>

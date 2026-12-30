@props([
    'accept' => [],
    'maxKb' => null,
    'totalKb' => null,
    'maxFiles' => null,
    'multiple' => true,
    'append' => true,
    'files' => null,
    'error' => null,
    'inputId' => null,
    'label' => null,
    'title' => null,
    'guide' => [],
    'mimes' => null,
    'remove' => null,
    'clear' => null,
    'paste' => false,
    'disabled' => false,
    'compact' => false,
    'icon' => 'attach_file',
    'buttonClass' => null,
    'preview' => false,
    'heading' => null,
    'mark' => false,
])

@php
    $model = (string) $attributes->whereStartsWith('wire:model')->first();
    $id = $inputId ?? 'attach-' . (\Illuminate\Support\Str::slug(str_replace('.', '-', $model)) ?: 'input');
    $extensions = is_string($accept) ? array_values(array_filter(explode(',', strtolower($accept)))) : array_values((array) $accept);
    $acceptAttr = $extensions ? '.' . implode(',.', $extensions) : null;
    $rows = is_iterable($files) ? collect($files)->values() : collect($files ? [$files] : []);
    $keys = $rows->map(fn ($file, $i) => method_exists($file, 'getFilename') ? $file->getFilename() : $i)->implode(',');
    $bytes = $rows->sum(fn ($file) => (int) (method_exists($file, 'getSize') ? $file->getSize() : 0));
    $errors = collect((array) $error)->filter()->values();
    $mb = fn (?int $kb) => convertToPersian((string) round($kb / 1024, 1));
    $label ??= $multiple ? 'انتخاب فایل‌ها' : 'انتخاب فایل';
    $title ??= $multiple ? 'فایل‌ها را اینجا رها کنید' : 'فایل را اینجا رها کنید';
    $options = [
        'model' => $model,
        'accept' => $extensions,
        'maxKb' => $maxKb,
        'totalKb' => $totalKb,
        'maxFiles' => $maxFiles,
        'multiple' => (bool) $multiple,
        'append' => (bool) $append,
        'paste' => (bool) $paste,
        'disabled' => (bool) $disabled,
        'msg' => [
            'timeout' => 'بارگذاری کامل نشد. فایل را دوباره انتخاب کنید.',
            'failed' => 'بارگذاری ناموفق بود. اتصال را بررسی کنید و دوباره انتخاب کنید.',
            'dead' =>'بارگذاری کامل نشد. صفحه را دوباره باز کنید و فایل را انتخاب کنید.',
            'failedName' => 'بارگذاری ناموفق',
            'wait' =>'بارگذاری قبلی هنوز تمام نشده است؛ کمی صبر کنید و دوباره انتخاب کنید.',
            'type' => 'نوع فایل مجاز نیست.' . ($mimes ? ' فقط ' . $mimes : ''),
            'size' => $maxKb ? 'حجم فایل زیاد است. حداکثر ' . $mb($maxKb) . ' مگابایت' : 'حجم فایل زیاد است.',
            'count' => $maxFiles ? 'حداکثر ' . convertToPersian((string) $maxFiles) . ' فایل مجاز است.' : 'تعداد فایل‌ها زیاد است.',
            'total' => $totalKb ? 'مجموع حجم فایل‌ها از ' . $mb($totalKb) . ' مگابایت بیشتر می‌شود.' : 'مجموع حجم فایل‌ها زیاد است.',
        ],
    ];
    if ($preview) {
        $options['preview'] = true;
    }
    $lines = array_values(array_filter([
        $mimes ? 'نوع مجاز: ' . $mimes : null,
        $maxKb ? 'هر فایل حداکثر ' . $mb($maxKb) . ' مگابایت' : null,
        $multiple && $maxFiles ? 'تا ' . convertToPersian((string) $maxFiles) . ' فایل' : null,
        $totalKb ? 'مجموع حجم حداکثر ' . $mb($totalKb) . ' مگابایت' : null,
        $paste ? 'تصویر کپی‌شده را با Ctrl+V بچسبانید' : null,
        ...$guide,
    ]));
    $iconBtn = 'inline-flex items-center justify-center h-8 w-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] transition-all duration-200 motion-reduce:transition-none active:scale-95 hover:bg-[var(--md-sys-color-on-surface)]/10';
@endphp

<div
    x-data="attach(@js($options))"
    x-on:change.capture="onChange($event)"
    x-on:livewire-upload-start="start()"
    x-on:livewire-upload-progress="step($event)"
    x-on:livewire-upload-finish="settle()"
    x-on:livewire-upload-error="failed()"
    x-on:livewire-upload-cancel="aborted()"
    x-on:paste="paste($event)"
    x-on:attach-drop.window="$event.detail.model === @js($model) && send([...$event.detail.files])"
    data-count="{{ $rows->count() }}"
    data-keys="{{ $keys }}"
    data-bytes="{{ $bytes }}"
    {{ $attributes->only(['class', 'id', 'x-bind:data-extra'])->class($compact ? ['relative shrink-0'] : ['@container flex flex-col gap-3']) }}
>
    <input
        type="file"
        id="{{ $id }}"
        x-ref="input"
        class="hidden"
        @if ($acceptAttr) accept="{{ $acceptAttr }}" @endif
        @if ($multiple) multiple @endif
        @disabled($disabled)
        {{ $attributes->whereStartsWith(['wire:', 'data-']) }}
    >

    @if ($compact)
        <div class="relative">
            @if ($buttonClass)
                <button type="button" x-on:click="pick()" x-bind:disabled="busy" @disabled($disabled) aria-label="{{ $title ?? $label ?? 'افزودن پیوست' }}" title="{{ $title ?? $label ?? 'افزودن پیوست' }}" class="{{ $buttonClass }}">
                    <span class="material-symbols-rounded text-[18px]">{{ $icon }}</span>
                </button>
            @else
                <x-ui.buttons.form variant="tonal" type="button" :icon="$icon" x-on:click="pick()" x-bind:disabled="busy" :disabled="$disabled">{{ $label }}</x-ui.buttons.form>
            @endif
            <span x-show="busy && !dead" x-cloak role="status" class="absolute inset-0 grid place-items-center rounded-lg bg-[var(--md-sys-color-surface)]/85 text-[10px] font-bold tabular-nums text-[var(--md-sys-color-primary)]" x-text="fa(Math.round(progress)) + '٪'"></span>
        </div>

        <div x-show="busy || dead || rejected.length ||{{ $errors->isNotEmpty() ? 'true' : 'false' }}" x-cloak class="absolute bottom-full end-0 z-20 mb-2 flex max-h-40 w-64 max-w-[80vw] flex-col gap-1 overflow-y-auto rounded-xl bg-[var(--md-sys-color-surface-container-high)] p-2 text-[11px] shadow-lg">
            <p x-show="busy && !dead" class="flex items-center justify-between gap-2 text-[var(--md-sys-color-on-surface-variant)]">
                <span x-text="cancelling ? 'در حال لغو…' : (stalled ? 'ارتباط کند شده است…' : 'در حال بارگذاری…')"></span>
                <button type="button" x-show="cancellable" x-on:click="cancel()" class="font-bold text-[var(--md-sys-color-primary)] hover:underline">لغو</button>
            </p>
            <p x-show="dead" x-cloak x-data="{ sure: false }" x-effect="if (!dead) sure = false" role="alert" class="flex items-center justify-between gap-2 font-medium text-[var(--md-sys-color-error)]">
                <span x-text="sure ? 'متن و فایل‌های ذخیره‌نشده از بین می‌رود. مطمئن هستید؟' : @js($options['msg']['dead'])">{{ $options['msg']['dead'] }}</span>
                <button type="button" x-on:click="sure ? window.location.reload() : sure = true" class="shrink-0 font-bold underline" x-text="sure ? 'بله' : 'بارگذاری دوباره'">بارگذاری دوباره</button>
            </p>
            @foreach ($errors as $message)
                <p wire:key="attach-{{ $id }}-error-{{ $loop->index }}" data-server role="alert" class="flex items-start gap-1 font-medium text-[var(--md-sys-color-error)]">
                    <span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}
                </p>
            @endforeach
            <template x-for="(item, index) in rejected" x-bind:key="item.name + index">
                <p role="alert" class="flex items-start gap-1 font-medium text-[var(--md-sys-color-error)]">
                    <span class="material-symbols-rounded text-[14px]">error</span>
                    <span class="min-w-0 flex-1"><bdi class="font-bold" x-text="item.name"></bdi>: <span x-text="item.reason"></span></span>
                    <button type="button" x-on:click="dismiss(index)" aria-label="بستن"><span class="material-symbols-rounded text-[14px]">close</span></button>
                </p>
            </template>
        </div>
    @else
    @if ($heading)
        <p class="-mb-1.5 px-1 text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $heading }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</p>
    @endif
    <div
        x-on:dragenter.prevent="over = true"
        x-on:dragover.prevent="over = true"
        x-on:dragleave.prevent="over = false"
        x-on:drop.prevent="drop($event)"
        x-on:click="if (!$event.target.closest('button')) pick()"
        x-bind:class="over ? 'border-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-primary-container)]/30' : 'border-[var(--md-sys-color-outline)]/40 bg-[var(--md-sys-color-surface-container-low)]'"
        class="flex flex-col items-center gap-3 rounded-2xl border-2 border-dashed px-4 py-5 text-center transition-colors duration-200 motion-reduce:transition-none @2xl:flex-row @2xl:gap-4 @2xl:px-5 @2xl:text-start @if (!$disabled) cursor-pointer @else opacity-60 @endif"
    >
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
            <span class="material-symbols-rounded text-[26px]">cloud_upload</span>
        </span>

        <div class="flex min-w-0 flex-col items-center gap-1 @2xl:flex-1 @2xl:items-start">
            <p class="text-sm font-bold" x-text="over ? @js($multiple ? 'رها کنید تا اضافه شود' : 'رها کنید تا جایگزین شود') : @js($title)">{{ $title }}</p>
            @if ($lines)
                <p class="text-xs text-[var(--md-sys-color-on-surface-variant)]">{{ implode(' · ', array_slice($lines, 0, 3)) }}</p>
            @endif
        </div>

        <div class="flex items-center gap-1">
            <x-ui.buttons.form variant="tonal" type="button" x-on:click.stop="pick()" :disabled="$disabled">{{ $label }}</x-ui.buttons.form>
            @if ($lines)
                <button type="button" x-on:click.stop="guide = !guide" x-bind:aria-expanded="guide" class="{{ $iconBtn }}" title="راهنمای پیوست" aria-label="راهنمای پیوست">
                    <span class="material-symbols-rounded text-[18px]">help</span>
                </button>
            @endif
        </div>
    </div>

    @if ($lines)
        <div x-show="guide" x-cloak x-collapse wire:key="attach-{{ $id }}-guide" class="rounded-xl bg-[var(--md-sys-color-primary-container)]/40 p-3 text-xs flex flex-col gap-1.5">
            @foreach ($lines as $line)
                <p class="flex items-center gap-2"><span class="material-symbols-rounded text-[16px] shrink-0">check_circle</span><span>{{ $line }}</span></p>
            @endforeach
        </div>
    @endif

    <div x-show="busy && !dead" x-cloak wire:key="attach-{{ $id }}-loader" role="status" class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between text-xs tabular-nums text-[var(--md-sys-color-on-surface-variant)]">
            <span x-text="cancelling ? 'در حال لغو…' : (stalled ? 'ارتباط کند شده است…' : 'در حال بارگذاری…')"></span>
            <span class="flex items-center gap-2">
                <span x-text="fa(Math.round(progress)) + '٪'"></span>
                <button type="button" x-show="cancellable" x-on:click="cancel()" class="font-bold text-[var(--md-sys-color-primary)] hover:underline">لغو</button>
            </span>
        </div>
        <div class="h-1 overflow-hidden rounded-full bg-[var(--md-sys-color-surface-variant)]">
            <div class="h-full rounded-full bg-[var(--md-sys-color-primary)] transition-all duration-300 motion-reduce:transition-none" x-bind:style="{ width: progress + '%' }"></div>
        </div>
    </div>

    <div x-show="dead" x-cloak x-data="{ sure: false }" x-effect="if (!dead) sure = false" role="alert" class="flex items-center justify-between gap-2 rounded-xl bg-[var(--md-sys-color-error-container)]/40 p-2.5 text-[12px] font-medium text-[var(--md-sys-color-error)]">
        <span x-text="sure ? 'متن و فایل‌های ذخیره‌نشده از بین می‌رود. مطمئن هستید؟' : @js($options['msg']['dead'])">{{ $options['msg']['dead'] }}</span>
        <button type="button" x-on:click="sure ? window.location.reload() : sure = true" class="shrink-0 font-bold underline" x-text="sure ? 'بله، بارگذاری دوباره' : 'بارگذاری دوباره صفحه'">بارگذاری دوباره صفحه</button>
    </div>

    @foreach ($errors as $message)
        <p wire:key="attach-{{ $id }}-error-{{ $loop->index }}" data-server role="alert" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>{{ $message }}
        </p>
    @endforeach

    <template x-for="(item, index) in rejected" x-bind:key="item.name + index">
        <div role="alert" class="flex items-center gap-2 rounded-xl bg-[var(--md-sys-color-error-container)]/25 p-2.5 text-[12px]">
            <span class="material-symbols-rounded text-[18px] shrink-0 text-[var(--md-sys-color-error)]">error</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold" dir="auto" x-text="item.name"></p>
                <p class="font-medium text-[var(--md-sys-color-error)]" x-text="item.reason"></p>
            </div>
            <button type="button" x-on:click="dismiss(index)" class="{{ $iconBtn }}" title="بستن" aria-label="بستن">
                <span class="material-symbols-rounded text-[18px]">close</span>
            </button>
        </div>
    </template>

    @if ($rows->isNotEmpty())
        <ul class="grid gap-2 @2xl:grid-cols-2" wire:key="attach-{{ $id }}-list">
            @foreach ($rows as $index => $file)
                @php
                    $name = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : (string) $file;
                    $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
                    $thumb = null;
                    try {
                        $thumb = method_exists($file, 'isPreviewable') && $file->isPreviewable() ? $file->temporaryUrl() : null;
                    } catch (\Throwable) {
                    }
                    $key = method_exists($file, 'getFilename') ? $file->getFilename() : $index;
                    $pdf = $preview && ! $thumb && strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'pdf';
                @endphp
                <li wire:key="attach-{{ $id }}-file-{{ $key }}" class="flex items-center gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-low)] p-2.5">
                    <div class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                        @if ($thumb)
                            @if ($preview)<a href="{{ $thumb }}" data-fancybox="attach-{{ $id }}" data-type="image" class="block h-full w-full" aria-label="پیش‌نمایش">@endif<img src="{{ $thumb }}" alt="" class="h-full w-full object-cover">@if ($preview)</a>@endif
                        @else
                            <span class="material-symbols-rounded text-[22px]">draft</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold" dir="auto">{{ $name }}</p>
                        <p class="text-xs tabular-nums text-[var(--md-sys-color-on-surface-variant)]" x-text="fmt({{ $size }})"></p>
                    </div>
                    @if ($preview && $thumb)<a href="{{ $thumb }}" data-fancybox="attach-{{ $id }}-eye" data-type="image" class="{{ $iconBtn }}" title="پیش‌نمایش" aria-label="پیش‌نمایش">
                            <span class="material-symbols-rounded text-[18px]">visibility</span>
                        </a>@elseif ($pdf)<button type="button" x-show="has(@js($name), {{ $size }})" x-cloak x-on:click="view(@js($name), {{ $size }})" class="{{ $iconBtn }}" title="پیش‌نمایش" aria-label="پیش‌نمایش">
                            <span class="material-symbols-rounded text-[18px]">visibility</span>
                        </button>@endif@if ($remove)
                        <x-ui.modals.close-button close="" label="حذف" wire:click="{{ str_contains($remove, '(') && ! str_contains($remove, '{key}') ? $remove : (str_contains($remove, '{key}') ? str_replace('{key}', $key, $remove) : $remove . '(' . $index . ')') }}" class="sm:!w-8 sm:!h-8 [&>span:last-child]:!text-[18px]"/>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($clear && $rows->count() > 1)
            <div wire:key="attach-{{ $id }}-clear" class="flex">
                <x-ui.buttons.form variant="tonal" type="button" wire:click="{{ $clear }}">پاک‌کردن همه</x-ui.buttons.form>
            </div>
        @endif
    @endif
    @endif
</div>

@props([
    'title',
    'action' => null,
    'confirmText' => 'ذخیره',
    'cancelText' => 'انصراف',
    'readonly' => false,
    'confirmWhen' => null,
    'confirmPrompt' => null,
    'contentClass' => '',
])

<x-ui.modals.base
    :title="$title"
    :content-class="$contentClass"
    :closable="false"
    :inline-close="$readonly"
    {{ $attributes }}
>
    <!-- Form Content Slot -->
    <div class="space-y-4">
        {{ $slot }}
    </div>

    <!-- Actions Slot -->
    <x-slot:actions>
        <x-ui.buttons.form
            variant="tonal"
            class="flex-1 md:flex-none md:min-w-36 !h-11"
            x-on:click="show = false"
            x-bind:disabled="uploading > 0"
        >
            {{ $readonly ? 'بستن' : $cancelText }}
        </x-ui.buttons.form>

        @unless($readonly)
            @php
                $confirmKey = $attributes->get('wire:key');
                $clickExpr = $confirmWhen
                    ? "!({$confirmWhen}) ? \$wire.{$action}() : (" . confirmDialog($action, $title, (string) $confirmPrompt, null, 'dispatch', 'danger') . ')'
                    : "\$wire.{$action}()";
            @endphp
            <div @if($confirmKey) wire:key="{{ $confirmKey }}-confirm" @endif class="flex-1 md:flex-none md:min-w-36">
            @if($confirmWhen)
                <span class="hidden" x-on:confirmation-confirmed.window="if ($event.detail.method === '{{ $action }}') { show = false; $wire.{{ $action }}() }"></span>
            @endif
            <x-ui.buttons.form
                class="w-full !text-sm !font-bold"
                data-tags-flush
                x-on:click="{{ $clickExpr }}"
                x-bind:disabled="uploading > 0"
                wire:loading.attr="disabled"
                wire:target="{{ $action }}"
                :loading="$action"
                loadingText="در حال پردازش..."
                aria-label="{{ $confirmText }}"
            >
                {{ $confirmText }}
            </x-ui.buttons.form>
            </div>
        @endunless
    </x-slot:actions>
</x-ui.modals.base>

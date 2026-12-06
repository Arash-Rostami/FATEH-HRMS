@props(['text', 'message' => null])

<button
    type="button"
    x-data="{ copied: false }"
    x-on:click="
        new Promise((resolve) => resolve(navigator.clipboard.writeText($el.dataset.text))).then(() => {
            copied = true;
            setTimeout(() => copied = false, 2000);
            @if($message) window.dispatchEvent(new CustomEvent('toast', { detail: { message: @js($message), type: 'success' } })); @endif
        }, () => window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'کپی ناموفق بود؛ متن را دستی کپی کنید.', type: 'error' } })));
    "
    data-text="{{ $text }}"
    {{ $attributes->merge(['title' => 'کپی در کلیپ‌بورد', 'class' => 'inline-flex items-center justify-center rounded-lg p-2 text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-primary)] transition-colors']) }}
>
    <template x-if="!copied">
        <span class="material-symbols-rounded text-[20px]">content_copy</span>
    </template>
    <template x-if="copied">
        <span class="material-symbols-rounded text-[20px] text-green-700 dark:text-green-400">check</span>
    </template>
</button>

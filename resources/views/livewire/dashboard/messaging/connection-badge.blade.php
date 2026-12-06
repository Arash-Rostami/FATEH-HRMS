<div x-show="$store.app.shaky" x-cloak role="status" class="flex items-center gap-2 px-4 pt-2.5 text-[11px]">
    <x-ui.badge variant="warning" class="min-w-0 gap-1">
        <span class="material-symbols-rounded !text-[12px]" aria-hidden="true">wifi_off</span>
        اتصال ناپایدار است؛ پیام شما ذخیره می‌ماند. پس از برقراری اتصال ارسال کنید
    </x-ui.badge>
    <button type="button" x-on:click="location.reload()" class="ms-auto shrink-0 font-bold text-[var(--md-sys-color-primary)] hover:underline">بارگذاری مجدد</button>
</div>

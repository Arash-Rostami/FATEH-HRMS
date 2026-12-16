<x-auth.card title="تأیید آدرس ایمیل" description="برای دسترسی کامل به سیستم، لطفاً ایمیل خود را تأیید کنید.">

    @if (session('statusSwitcher') == 'verification-link-sent')
        <div
            class="mb-6 p-4 rounded-xl bg-[var(--md-sys-color-primary-container)]/30 border border-[var(--md-sys-color-primary)]/20 text-[var(--md-sys-color-on-primary-container)] text-sm flex items-start gap-3 shadow-sm animate-slide-up">
            <span class="material-symbols-rounded text-[20px] mt-0.5">send</span>
            <div class="leading-relaxed font-medium">
                لینک تأیید جدید به آدرس ایمیل شما ارسال شد.
            </div>
        </div>
    @endif

    <div class="space-y-4 mt-8">
        <x-ui.buttons.form
            wire:click="sendVerification"
            icon="send"
            loading="sendVerification"
            loading-text="در حال ارسال..."
            class="w-full h-12 rounded-xl text-base font-bold">
            ارسال مجدد لینک تأیید
        </x-ui.buttons.form>

        <div class="relative flex py-1 items-center">
            <div class="flex-grow border-t border-[var(--md-sys-color-outline-variant)]/30"></div>
            <span
                class="flex-shrink-0 mx-4 text-[10px] font-bold text-[var(--md-sys-color-outline)] uppercase tracking-[0.2em] opacity-70">گزینه‌ها</span>
            <div class="flex-grow border-t border-[var(--md-sys-color-outline-variant)]/30"></div>
        </div>

        <x-ui.buttons.form
            variant="tonal"
            icon="logout"
            wire:click="logout"
            class="w-full !h-12 text-base font-bold !text-[var(--md-sys-color-error)]">
            خروج از حساب کاربری
        </x-ui.buttons.form>
    </div>

    <div class="mt-8 pt-4 border-t border-[var(--md-sys-color-outline-variant)]/20">
        <div class="flex flex-col gap-2">
            <div
                class="flex items-center gap-2 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] opacity-80">
                <span
                    class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">mark_email_read</span>
                <span>اگر ایمیلی دریافت نکردید، پوشه Spam را بررسی کنید.</span>
            </div>
        </div>
    </div>
    </x-auth.card>

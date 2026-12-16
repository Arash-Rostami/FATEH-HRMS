<x-auth.card-no-signup icon="fingerprint" title="بازیابی رمز عبور" description="ایمیل سازمانی خود را وارد کنید تا لینک امن تغییر رمز برایتان ارسال شود (لینک به مدت ۶۰ دقیقه معتبر).">
    <form wire:submit.prevent="send" class="space-y-6 mt-2">
        <div class="md3-input-group group relative">
            <div class="relative transition-transform duration-200 focus-within:scale-[1.01]">
                <input
                    wire:model.lazy="email"
                    @readonly($sent)
                    type="email"
                    id="email"
                    class="md3-input peer ps-14 pe-4 py-3.5 text-base"
                    placeholder=" "
                    required
                    autocomplete="email"
                />
                <label for="email" class="md3-label rtl:right-14 ltr:left-14 text-sm peer-focus:rtl:!right-4 peer-focus:ltr:!left-4 peer-[:not(:placeholder-shown)]:rtl:!right-4 peer-[:not(:placeholder-shown)]:ltr:!left-4">
                    آدرس ایمیل سازمانی
                </label>
                <span class="material-symbols-rounded absolute top-[18px] rtl:right-4 ltr:left-4 text-[22px] text-[var(--md-sys-color-on-surface-variant)] transition-colors duration-200 peer-focus:text-[var(--md-sys-color-primary)] pointer-events-none">
                    alternate_email
                </span>
            </div>
            @error('email')
            <div class="mt-1 flex items-center gap-2 text-xs font-medium text-[var(--md-sys-color-error)] animate-slide-up">
                <span class="material-symbols-rounded text-[16px]">error</span>
                <span>{{ $message }}</span>
            </div>
            @enderror
        </div>

        <div class="space-y-4 pt-6">
            @if ($sent)
                <div wire:key="forgot-password-sent"
                     class="p-4 rounded-xl bg-[var(--md-sys-color-primary-container)]/30 border border-[var(--md-sys-color-primary)]/20 text-[var(--md-sys-color-on-primary-container)] text-sm flex items-start gap-3 shadow-sm animate-slide-up"
                     role="status">
                    <span class="material-symbols-rounded text-[20px] mt-0.5">check_circle</span>
                    <div class="leading-relaxed font-medium">لینک بازیابی رمز عبور به ایمیل شما ارسال شد.</div>
                </div>
            @else
            <x-ui.buttons.form
                wire:key="forgot-password-send"
                type="submit"
                icon="lock_reset"
                loading="send"
                loading-text="در حال پردازش..."
                class="w-full h-12 rounded-xl text-base font-bold">
                ارسال لینک بازیابی
            </x-ui.buttons.form>
            @endif

            <div class="relative flex py-1 items-center">
                <div class="flex-grow border-t border-[var(--md-sys-color-outline-variant)]/30"></div>
                <span class="flex-shrink-0 mx-4 text-[10px] font-bold text-[var(--md-sys-color-outline)] uppercase tracking-[0.2em] opacity-70">یا</span>
                <div class="flex-grow border-t border-[var(--md-sys-color-outline-variant)]/30"></div>
            </div>

            <x-ui.buttons.form
                variant="tonal"
                icon="arrow_forward"
                :href="route('login')"
                class="w-full !h-12 text-base font-bold">
                بازگشت به صفحه ورود
            </x-ui.buttons.form>
        </div>
    </form>

</x-auth.card-no-signup>

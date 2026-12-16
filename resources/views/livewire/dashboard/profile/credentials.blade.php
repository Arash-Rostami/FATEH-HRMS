@use('App\Support\LockPolicy')

<div class="space-y-5 animate-[fade-in_0.4s_ease-out]" dir="rtl">

    {{-- Security Warning Banner --}}
    <div class="relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)] p-5">
        <div class="absolute -right-4 -top-4 opacity-[0.08] pointer-events-none">
            <span class="material-symbols-rounded text-[100px]">vpn_key</span>
        </div>
        <div class="relative z-10 flex gap-4 items-start md:items-center">
            <div class="w-10 h-10 flex-shrink-0 rounded-xl bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)] flex items-center justify-center shadow-inner">
                <span class="material-symbols-rounded text-[22px]">gpp_bad</span>
            </div>
            <div>
                <h3 class="text-sm font-bold tracking-tight mb-0.5">محرمانگی اطلاعات ورود</h3>
                <p class="text-xs opacity-90 leading-relaxed">اطلاعات ورود را محرمانه نگه دارید و
                    در اختیار دیگران نگذارید.</p>
            </div>
        </div>
    </div>

    {{-- Change Own Password (collapsed by default) --}}
    <x-ui.tools-panel wire:key="credentials-password-panel" title="تغییر رمز عبور" icon="password" class="w-full">
            <form wire:submit.prevent="savePassword" class="space-y-4">
                <x-ui.forms.input
                    type="password"
                    wire:model="passwordForm.current_password"
                    name="passwordForm.current_password"
                    label="رمز عبور فعلی"
                    icon="lock"
                    mark
                />

                <x-ui.forms.input
                    type="password"
                    wire:model="passwordForm.password"
                    name="passwordForm.password"
                    label="رمز عبور جدید"
                    icon="key"
                    mark
                />

                <x-ui.forms.input
                    type="password"
                    wire:model="passwordForm.password_confirmation"
                    name="passwordForm.password_confirmation"
                    label="تکرار رمز عبور جدید"
                    icon="key"
                    mark
                />

                <div class="flex items-center justify-end pt-2">
                    <x-ui.buttons.form
                        type="submit"
                        loading="savePassword"
                        loading-text="در حال ذخیره..."
                        icon="task_alt"
                    >
                        تغییر رمز عبور
                    </x-ui.buttons.form>
                </div>
            </form>
    </x-ui.tools-panel>

    @if(LockPolicy::isHolder(auth()->user()))
        <a wire:key="credentials-module-locks" href="{{ route('filament.admin.pages.module-locks') }}" target="_blank" rel="noopener noreferrer"
           class="group relative overflow-hidden flex items-center justify-between gap-2 rounded-xl px-4 py-3 shadow-sm hover:bg-[var(--md-sys-color-surface-variant)]/30 transition-colors bg-[var(--md-sys-color-surface-container-highest)]">
            <x-ui.card-bar/>
            <span class="flex items-center gap-2 text-sm font-bold text-[var(--md-sys-color-on-surface)]">
                <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">lock</span>
                {{ __('resources/lock/strings.manage.title') }}
            </span>
            <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-surface-variant)]">chevron_left</span>
        </a>
    @endif

    @unless(tenantOff('correspondence'))
        @include('livewire.dashboard.profile.credentials.sign-code')
    @endunless

    @include('components.dashboard.header.focus-chip')

    @if($this->hasAnyCredentials)
        <div wire:key="credentials-list" class="space-y-5">
        {{-- Search --}}
        <div class="relative max-w-sm">
            <x-ui.forms.input
                    wire:model.live.debounce.500ms="search"
                    label="جست‌وجوی نام سامانه…"
                    name="search"
                    icon="search"
            />
        </div>

        {{-- Credentials Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($this->credentials as $cred)
                <div wire:key="cred-{{ $cred->id }}" data-rf="credentials-{{ $cred->id }}"
                     class="group relative flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] overflow-hidden transition-all duration-200 shadow-sm">

                    {{-- Top accent --}}
                    <x-ui.card-bar/>

                    {{-- Watermark --}}
                    <div class="absolute bottom-2 left-2 opacity-[0.04] pointer-events-none group-hover:opacity-[0.07] transition-opacity duration-500">
                        <span class="material-symbols-rounded text-[80px] -rotate-12">vpn_key</span>
                    </div>

                    <div class="p-5 flex flex-col gap-4 relative z-10 h-full">
                        {{-- App Name --}}
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] flex items-center justify-center flex-shrink-0 shadow-inner">
                                <span class="material-symbols-rounded text-[20px]">terminal</span>
                            </div>
                            <h3 class="font-bold text-base text-[var(--md-sys-color-on-surface)] truncate"
                                title="{{ $cred->app_name }}">{{ $cred->app_name }}</h3>
                        </div>

                        {{-- Username --}}
                        <div>
                            <div class="text-[10px] uppercase tracking-widest font-bold text-[var(--md-sys-color-on-surface-variant)] mb-1.5">
                                نام کاربری
                            </div>
                            <div class="flex items-center justify-between rounded-xl px-3 py-2 transition-colors bg-[var(--md-sys-color-surface-container-highest)]">
                                <span class="font-mono text-sm truncate select-all text-[var(--md-sys-color-on-surface)] flex-1"
                                      dir="ltr">{{ $cred->username }}</span>
                                <x-ui.buttons.copy text="{{ $cred->username }}" message="نام کاربری کپی شد"/>
                            </div>
                        </div>

                        {{-- Password --}}
                        <div x-data="{ show: false }">
                            <div class="text-[10px] uppercase tracking-widest font-bold text-[var(--md-sys-color-on-surface-variant)] mb-1.5">
                                رمز عبور
                            </div>
                            <div class="flex items-center justify-between rounded-xl px-3 py-2 transition-colors bg-[var(--md-sys-color-surface-container-highest)]">
                                <div class="flex items-center gap-2 overflow-hidden flex-1">
                                    <button type="button" @click="show = !show"
                                            class="flex-shrink-0 text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] transition-colors focus:outline-none">
                                        <span class="material-symbols-rounded text-[18px]"
                                              x-text="show ? 'visibility_off' : 'visibility'"></span>
                                    </button>
                                    <span x-show="!show"
                                          class="font-mono text-sm tracking-[0.3em] text-[var(--md-sys-color-on-surface-variant)] pt-1">••••••••</span>
                                    <span x-show="show" x-cloak
                                          class="font-mono text-sm truncate select-all text-[var(--md-sys-color-on-surface)]"
                                          dir="ltr">{{ $cred->password }}</span>
                                </div>
                                <x-ui.buttons.copy text="{{ $cred->password }}" class="flex-shrink-0" message="رمز عبور کپی شد"/>
                            </div>
                        </div>

                        {{-- Note --}}
                        @if($cred->note)
                            <div class="flex gap-2 p-3 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                                <span class="material-symbols-rounded text-[15px] flex-shrink-0 mt-0.5">info</span>
                                <p class="text-[11px] leading-relaxed">{{ Str::limit($cred->note, 80) }}</p>
                            </div>
                        @endif

                        {{-- Link CTA --}}
                        @if($cred->link)
                            <div class="mt-auto pt-1">
                                <x-ui.buttons.form :href="$cred->link" target="_blank" rel="noopener noreferrer" variant="primary" icon="open_in_new" class="w-full">
                                    ورود به سامانه
                                </x-ui.buttons.form>
                            </div>
                        @endif
                    </div>
                </div>

            @empty
                <div wire:key="credentials-empty" class="col-span-full rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                    <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="هیچ سامانه‌ای با عبارت «{{ $search }}» مطابقت ندارد." variant="search">
                        <x-ui.buttons.form variant="tonal" wire:click="$set('search', '')">پاک کردن جستجو</x-ui.buttons.form>
                    </x-ui.empty>
                </div>
            @endforelse
        </div>
        </div>

    @else
        <div wire:key="credentials-none" class="contents">
            <x-ui.empty icon="no_accounts" title="اطلاعاتی برای نمایش وجود ندارد" description="هیچ حساب کاربری برای سامانه‌های سازمانی توسط ادمین برای شما تعریف نشده است."/>
        </div>
    @endif

</div>

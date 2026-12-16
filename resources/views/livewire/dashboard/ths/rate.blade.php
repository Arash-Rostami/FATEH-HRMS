@if ($ticketToRate = $this->ticketToRate)
    <div wire:key="ths-rate" class="max-w-2xl mx-auto">
        <div class="flex flex-col items-center text-center space-y-6">
            <div class="w-16 h-16 bg-[var(--md-sys-color-primary-container)] rounded-2xl flex items-center justify-center text-[var(--md-sys-color-on-primary-container)] mb-2">
                <span class="material-symbols-rounded text-3xl">task_alt</span>
            </div>

            <div>
                <h3 class="text-xl font-bold text-[var(--md-sys-color-on-surface)] mb-2 tracking-tight">رضایت از رسیدگی به تیکت</h3>
                <p class="text-sm text-[var(--md-sys-color-on-surface-variant)] leading-relaxed max-w-md mx-auto">
                    تیکت <span class="font-bold text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-primary-container)]/30 px-1.5 py-0.5 rounded-lg" dir="ltr">{{ $presenter->formatId($ticketToRate->toArray()) }}</span> با موضوع <span class="font-medium text-[var(--md-sys-color-on-surface)]">«{{ Str::limit($ticketToRate->request_subject, 40) }}»</span> بسته شده است. لطفاً به نحوهٔ رسیدگی امتیاز بدهید. ۱ ستاره یعنی کمترین رضایت و ۵ ستاره یعنی بیشترین رضایت.
                </p>
            </div>

            <form wire:submit.prevent="submitRating" class="w-full space-y-8 mt-4">
                <div class="space-y-4" x-data="{
                        hoverRating: 0,
                        currentRating: @entangle('rating.score'),
                        setHover(val) { this.hoverRating = val; },
                        resetHover() { this.hoverRating = 0; },
                        rate(val) { this.currentRating = val; }
                    }">
                    <label class="block text-sm font-semibold text-[var(--md-sys-color-on-surface)] mb-4">
                        امتیاز شما به نحوهٔ رسیدگی
                    </label>

                    <div class="flex items-center justify-center gap-2 sm:gap-4" dir="ltr" @mouseleave="resetHover()">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" aria-label="امتیاز {{ convertToPersian($i) }} از ۵"
                                    @mouseover="setHover({{ $i }})"
                                    @click="rate({{ $i }})"
                                    class="relative p-1 transition-all duration-300 transform outline-none rounded-xl focus-visible:ring-4 focus-visible:ring-[var(--md-sys-color-primary)]/20"
                                    :class="(hoverRating >= {{ $i }} || (!hoverRating && currentRating >= {{ $i }})) ? 'scale-110' : 'scale-100 opacity-60 hover:opacity-100'">

                                <span class="material-symbols-rounded text-4xl sm:text-5xl transition-colors duration-300"
                                      :class="(hoverRating >= {{ $i }} || (!hoverRating && currentRating >= {{ $i }}))
                                            ? 'text-[var(--md-sys-color-warning)] font-variation-fill'
                                            : 'text-[var(--md-sys-color-outline-variant)]'">
                                    star
                                </span>
                            </button>
                        @endfor
                    </div>
                    @error('rating.score')
                        <p wire:key="ths-rate-score-error" class="flex items-center justify-center gap-1 mt-2 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
                            <span class="material-symbols-rounded text-[14px]">error</span>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="text-right">
                    <x-ui.forms.textarea label="توضیح ارزیابی (اختیاری)" name="rating.comment"
                                         wire:model="rating.comment" icon="chat" rows="4"/>
                </div>

                <div class="flex justify-end pt-2 border-t border-[var(--md-sys-color-outline-variant)]/40">
                    <x-ui.buttons.form
                        type="submit"
                        loading="submitRating"
                        loading-text="در حال ثبت..."
                        icon="task_alt"
                        class="w-full sm:w-auto"
                    >
                        ثبت بازخورد
                    </x-ui.buttons.form>
                </div>
            </form>
        </div>
    </div>
@endif

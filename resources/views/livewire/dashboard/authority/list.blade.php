@php
    $presenter = new \App\Livewire\Dashboard\Authority\Presentation\AuthorityPresenter();
@endphp

<div class="space-y-2 !animate-slide-over-in">
    @forelse($this->authorities as $index => $authority)
        @php
            ['details' => $details, 'approved' => $approved, 'badge' => $badge, 'coDelegate' => $coDelegate] = $presenter->rowState($authority);
        @endphp

        <div
            wire:key="authority-{{ $authority->id }}" data-rf="authority-{{ $authority->id }}"
            x-data="{ open: false }"
            x-init="open = $el.closest('[data-authority-page]')?.getAttribute('data-authority-open') === '1'"
            @authority-toggle-all.window="open = $event.detail.open"
            @record-focus.window="if ($event.detail.type === 'authority' && $event.detail.id === {{ $authority->id }}) open = true"
            class="group relative rounded-2xl shadow-sm bg-[var(--md-sys-color-surface)] overflow-hidden transition-all duration-200"
        >
            <x-ui.card-bar/>
            <x-ui.buttons.form variant="none" class="!w-full !justify-start gap-3 rounded-none px-5 py-3.5 text-right hover:bg-[var(--md-sys-color-surface-container-low)]" @click="open = !open" x-bind:aria-expanded="open">
                <span
                    class="shrink-0 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)] w-6 text-center">
                    {{ convertToPersian(str_pad($index + 1, 2, '0', STR_PAD_LEFT)) }}
                </span>

                <div class="flex-1 min-w-0 text-start">
                    <p class="text-sm font-semibold text-[var(--md-sys-color-on-surface)] leading-snug truncate">
                        {{ superClean($details['duty'] ?? '—') }}
                    </p>
                    <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] mt-0.5 flex items-center gap-1">
                        <span
                            class="material-symbols-rounded text-[13px]">{{ $presenter->responsibleIcon($authority) }}</span>
                        {{ $presenter->responsibleLabel($authority) }}
                    </p>
                </div>

                @if($approved)
                    <span class="hidden sm:inline text-[10px] font-medium px-2 py-0.5 rounded-lg {{ $badge['class'] }}">
                        {{ $badge['label'] }}
                    </span>
                @endif

                <span
                    class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200"
                    :class="open ? 'rotate-180' : ''">
                    expand_more
                </span>
            </x-ui.buttons.form>

            <div x-show="open" x-collapse class="overflow-hidden">
                <div class="border-t border-[var(--md-sys-color-outline-variant)]/20 bg-[var(--md-sys-color-surface-container-lowest)]">
                    <p class="px-5 py-3 text-sm leading-7 text-[var(--md-sys-color-on-surface)]">{{ superClean($details['duty'] ?? '—', 5000) }}</p>

                    @if($approved || $coDelegate)
                        <div
                            class="px-5 py-2.5 flex flex-wrap items-center gap-x-8 gap-y-1.5 border-b border-[var(--md-sys-color-outline-variant)]/20">
                            @if($approved)
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-[10px] uppercase tracking-widest text-[var(--md-sys-color-on-surface-variant)]">تفویض مصوب</span>
                                    <span
                                        class="text-[10px] font-semibold px-2 py-0.5 rounded-lg {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                </div>
                            @endif
                            @if($coDelegate)
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-[10px] uppercase tracking-widest text-[var(--md-sys-color-on-surface-variant)]">تفویض مشترک</span>
                                    <span
                                        class="text-xs font-medium text-[var(--md-sys-color-on-surface)]">{{ $coDelegate }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($activeTab === 'manager')
                        <div wire:key="authority-manager-{{ $authority->id }}" class="divide-y divide-[var(--md-sys-color-outline-variant)]/20">
                            @foreach($presenter->managerRows($details) as $row)
                                <div class="flex items-center gap-3 px-5 py-2.5">
                                    <span
                                        class="material-symbols-rounded text-[15px] text-[var(--md-sys-color-on-surface-variant)] shrink-0">{{ $row['icon'] }}</span>
                                    <span
                                        class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] w-28 shrink-0">{{ $row['label'] }}</span>
                                    <span
                                        class="text-xs font-medium {{ $row['color'] ?? 'text-[var(--md-sys-color-on-surface)]' }}">{{ $row['value'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                </div>
            </div>
        </div>

    @empty
        <div wire:key="authority-empty" class="contents">
            <x-ui.empty icon="policy" title="اختیار سازمانی پیدا نشد" description="واحد دیگری را انتخاب کنید یا عبارت جست‌وجو را تغییر دهید." variant="list" />
        </div>
    @endforelse

    @if($this->authorities->hasMorePages() && $this->perPage < 100)
        <x-ui.buttons.load-more page wire:key="authority-load-more" action="loadMore" wire:island="authorities" />
    @elseif($this->authorities->total() > 100)
        <p wire:key="authority-cap" class="px-1 pt-3 text-xs text-[var(--md-sys-color-on-surface-variant)]">بیش از {{ convertToPersian(100) }} مورد است. جست‌وجو را محدودتر کنید.</p>
    @endif
</div>

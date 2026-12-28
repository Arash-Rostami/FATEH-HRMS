<div wire:key="feed-lottery-{{ $feed->id }}" class="mt-4 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3 space-y-2" dir="rtl">
    <div class="flex items-center justify-between gap-2 flex-wrap px-1">
        <x-ui.badge :variant="$lottery['delayed'] ? 'warning' : 'info'">
            <span class="material-symbols-rounded !text-[14px] ml-1">{{ $lottery['finished'] ? 'task_alt' : ($lottery['delayed'] ? 'schedule' : 'celebration') }}</span>
            {{ $lottery['finished'] ? 'قرعه‌کشی انجام شد' : ($lottery['delayed'] ? 'قرعه‌کشی به تأخیر افتاده' : 'قرعه‌کشی دارد') }}
        </x-ui.badge>
        <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">مهلت رأی: {{ $lottery['closes'] }}</span>
    </div>

    @if($lottery['prize'])
        <p wire:key="feed-lottery-prize" class="px-1 text-[12px] font-medium text-[var(--md-sys-color-on-surface)]">جایزه: {{ $lottery['prize'] }}</p>
    @endif

    @if($lottery['winners'])
        <div wire:key="feed-lottery-winners" class="space-y-2">
            @foreach(array_slice($lottery['winners'], 0, 3) as $winner)
                @include('livewire.dashboard.tab.feeds.winner', ['winner' => $winner, 'order' => $loop->iteration])
            @endforeach

            @if(count($lottery['winners']) > 3)
                <div wire:key="feed-lottery-rest" x-data="{ open: false }">
                    <x-ui.buttons.form variant="none" x-on:click="open = !open" x-bind:aria-expanded="open"
                                       class="w-full !justify-between p-3 rounded-xl bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-primary)] text-sm font-bold hover:bg-[var(--md-sys-color-primary-container)]/30">
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-rounded text-xl">emoji_events</span>
                            <span>سایر برندگان ({{ convertToPersian(count($lottery['winners']) - 3) }})</span>
                        </span>
                        <span class="material-symbols-rounded transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </x-ui.buttons.form>
                    <div x-show="open" x-collapse x-cloak>
                        <div class="space-y-2 pt-2">
                            @foreach(array_slice($lottery['winners'], 3) as $winner)
                                @include('livewire.dashboard.tab.feeds.winner', ['winner' => $winner, 'order' => $loop->iteration + 3])
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <p class="px-1 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                {{ convertToPersian($lottery['participants']) }} شرکت‌کننده · قرعه بین {{ $lottery['rule'] }} · {{ $lottery['drawn'] }}
            </p>
        </div>
    @endif

    @if($lottery['canRun'])
        <div wire:key="feed-lottery-run" class="flex justify-end">
            <x-ui.buttons.form size="sm" icon="celebration" data-title="{{ $lottery['title'] }}" x-on:click="openDraw({{ $feed->id }}, $el.dataset.title)">برگزاری قرعه‌کشی</x-ui.buttons.form>
        </div>
    @endif
</div>

<section dir="rtl" aria-label="قدردانی‌ها" class="mx-auto max-w-2xl space-y-4 text-start text-[var(--md-sys-color-on-surface)]">
    <div role="group" aria-label="نوع قدردانی" class="flex flex-wrap gap-2">
        <x-ui.buttons.form :variant="$received ? 'primary' : 'ghost'" wire:click="chooseDirection('received')"
            aria-pressed="{{ $received ? 'true' : 'false' }}">
            دریافت‌شده
        </x-ui.buttons.form>
        <x-ui.buttons.form :variant="$received ? 'ghost' : 'primary'" wire:click="chooseDirection('sent')"
            aria-pressed="{{ $received ? 'false' : 'true' }}">
            ارسال‌شده
        </x-ui.buttons.form>
    </div>

    <ol class="relative isolate max-h-[58dvh] space-y-4 overflow-y-auto p-2">
        @php
            $month = null;
        @endphp
        @forelse($notes as $appreciation)
            @php
                $person = $received ? $appreciation->sender : $appreciation->recipient;
                $entryMonth = convertToPersian(toJalali($appreciation->created_at, 'F Y'));
            @endphp
            @if($entryMonth !== $month)
                <li wire:key="appreciation-month-{{ $appreciation->id }}" class="relative flex justify-start sm:justify-center">
                    <span class="rounded-lg bg-[var(--md-sys-color-primary-container)] px-3 py-1 text-xs text-[var(--md-sys-color-on-primary-container)]">{{ $entryMonth }}</span>
                </li>
                @php
                    $month = $entryMonth;
                @endphp
            @endif
            <li wire:key="profile-appreciation-{{ $appreciation->id }}"
                class="relative grid gap-2 ps-5 before:absolute before:inset-y-[-1rem] before:start-1 before:w-0.5 before:bg-[var(--md-sys-color-outline-variant)] after:absolute after:start-0 after:top-3 after:size-2.5 after:rounded-full after:bg-[var(--md-sys-color-primary)] sm:grid-cols-2 sm:items-center sm:gap-8 sm:ps-0 sm:before:start-1/2 sm:after:start-[calc(50%-4px)] sm:after:top-[calc(50%-4px)]">
                <div @class(['rounded-xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-low)] p-3', 'sm:col-start-2 sm:row-start-1' => $loop->even])>
                    <div class="flex items-center gap-2 text-sm font-bold">
                        <span class="material-symbols-rounded text-[var(--md-sys-color-primary)]" aria-hidden="true">{{ $appreciation->sticker->icon() }}</span>
                        {{ $appreciation->sticker->label() }}
                    </div>
                    <div class="mt-1 text-xs text-[var(--md-sys-color-on-surface-variant)]">{{ $received ? 'از طرف' : 'برای' }} <bdi>{{ $person->name }}</bdi></div>
                </div>
                <time @class(['text-xs text-[var(--md-sys-color-on-surface-variant)]', 'sm:col-start-1 sm:row-start-1 sm:text-end' => $loop->even])
                    datetime="{{ $appreciation->created_at->toAtomString() }}">{{ convertToPersian(toJalali($appreciation->created_at, 'j F Y')) }}</time>
            </li>
        @empty
            <li class="rounded-xl bg-[var(--md-sys-color-surface-container-low)] p-4 text-sm">
                {{ $received ? 'هنوز قدردانی دریافت نشده است.' : 'هنوز قدردانی ارسال نشده است.' }}
            </li>
        @endforelse
    </ol>

    {{ $notes->links() }}
</section>

<section dir="rtl" class="mx-auto max-w-3xl space-y-5 rounded-2xl bg-[var(--md-sys-color-surface-container-low)] p-4">
    <h2 class="text-lg font-bold">تابلوی قدردانی</h2>
    <div role="group" aria-label="نوع رتبه‌بندی" class="flex gap-2">
        <x-ui.buttons.form :variant="$rankReceived ? 'primary' : 'ghost'" wire:click="rankAppreciations(true)"
            aria-pressed="{{ $rankReceived ? 'true' : 'false' }}">بیشترین دریافت</x-ui.buttons.form>
        <x-ui.buttons.form :variant="$rankReceived ? 'ghost' : 'primary'" wire:click="rankAppreciations(false)"
            aria-pressed="{{ $rankReceived ? 'false' : 'true' }}">بیشترین ارسال</x-ui.buttons.form>
    </div>

    @php
        $ranking = $this->appreciationRanking;
    @endphp
    <ol dir="ltr" class="mx-auto grid max-w-xl grid-cols-3 items-end pt-8 text-center">
        @foreach($ranking->take(3) as $person)
            @php
                $place = $loop->iteration;
                $payload = $statusPresenter->aboutPayload($person);
                $medal = ['text-amber-700 dark:text-amber-300', 'text-slate-600 dark:text-slate-300', 'text-orange-800 dark:text-orange-300'][$loop->index];
            @endphp
            <li dir="rtl" wire:key="appreciation-podium-{{ $person->id }}"
                @class(['relative isolate row-start-1 flex min-w-0 flex-col items-center gap-2 px-1 pb-4 before:absolute before:inset-x-0 before:bottom-0 before:-z-10',
                    'col-start-2 pb-8 before:top-12 before:rounded-t-3xl before:bg-[var(--md-sys-color-surface-container-highest)]' => $place === 1,
                    'col-start-1 before:top-9 before:rounded-l-2xl before:bg-[var(--md-sys-color-surface-container-high)]' => $place === 2,
                    'col-start-3 before:top-9 before:rounded-r-2xl before:bg-[var(--md-sys-color-surface-container-high)]' => $place === 3])>
                @if($place === 1)
                    <span class="material-symbols-rounded absolute bottom-full text-3xl {{ $medal }}" aria-hidden="true">crown</span>
                @endif
                <div class="relative mb-2 {{ $medal }}">
                    <img alt="" src="{{ $payload['user']['image'] }}" @class(['rounded-full border-3 border-current object-cover', 'size-20 sm:size-24' => $place === 1, 'size-14 sm:size-18' => $place !== 1])>
                    <span class="absolute -bottom-2 left-1/2 grid size-6 -translate-x-1/2 place-items-center rounded-full border border-current bg-[var(--md-sys-color-surface)] text-xs font-bold">{{ convertToPersian((string) $place) }}</span>
                </div>
                <button type="button" wire:click="openAboutMe({{ $person->id }})"
                    x-on:click="$dispatch('open-about-me', @js($payload))"
                    class="w-full break-words text-sm font-bold hover:underline"><bdi>{{ $person->name }}</bdi></button>
                <strong class="text-xl {{ $medal }}">{{ convertToPersian((string) $person->total) }}</strong>
            </li>
        @endforeach
    </ol>

    <ol start="4" class="space-y-2">
        @foreach($ranking->skip(3) as $person)
            @php
                $payload = $statusPresenter->aboutPayload($person);
            @endphp
            <li wire:key="appreciation-rank-{{ $person->id }}" class="flex items-center gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-high)] p-3 text-sm">
                <span>{{ convertToPersian((string) ($loop->iteration + 3)) }}</span>
                <img alt="" src="{{ $payload['user']['image'] }}" class="size-8 rounded-full object-cover">
                <button type="button" wire:click="openAboutMe({{ $person->id }})"
                    x-on:click="$dispatch('open-about-me', @js($payload))" class="min-w-0 flex-1 break-words text-start font-bold hover:underline"><bdi>{{ $person->name }}</bdi></button>
                <span>{{ convertToPersian((string) $person->total) }}</span>
            </li>
        @endforeach
    </ol>

    @if($ranking->isEmpty())
        <p>هنوز قدردانی ثبت نشده است.</p>
    @endif
</section>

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

    @if($note)
        <article wire:key="profile-appreciation-detail" class="space-y-3 rounded-2xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-low)] p-4 text-center">
            <div class="flex justify-start">
                <x-ui.buttons.form variant="ghost" icon="arrow_forward" wire:click="closeNote">بازگشت به قدردانی‌ها</x-ui.buttons.form>
            </div>
            <div aria-hidden="true" class="text-7xl leading-none">{{ $note->sticker->emoji() }}</div>
            <h3 class="font-bold">{{ $note->sticker->label() }}</h3>
            <p class="text-sm text-[var(--md-sys-color-on-surface-variant)]">
                <bdi>{{ $note->sender->name }}</bdi> از <bdi>{{ $note->recipient->name }}</bdi> قدردانی کرد
            </p>
            <p dir="auto" class="whitespace-pre-wrap break-words leading-7">{{ $note->message }}</p>
            <time class="block text-xs text-[var(--md-sys-color-on-surface-variant)]" datetime="{{ $note->created_at->toAtomString() }}">
                {{ convertToPersian(toJalali($note->created_at, 'j F Y')) }}
            </time>
        </article>
    @else
        <div wire:key="profile-appreciation-gallery" class="space-y-4">
            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                @forelse($notes as $appreciation)
                    @php($person = $received ? $appreciation->sender : $appreciation->recipient)
                    <button type="button" wire:key="profile-appreciation-tile-{{ $appreciation->id }}"
                            wire:click="openNote({{ $appreciation->id }})"
                            aria-label="{{ $appreciation->sticker->label() }}، {{ $person->name }}، مشاهده پیام"
                            class="relative grid aspect-square min-w-0 place-items-center rounded-2xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-high)] text-[var(--md-sys-color-on-surface)] hover:border-[var(--md-sys-color-primary)] focus-visible:outline-2 focus-visible:outline-[var(--md-sys-color-primary)]">
                        <span aria-hidden="true" title="{{ $person->name }}"
                              class="absolute top-1.5 left-1.5 grid size-6 place-items-center rounded-full bg-[var(--md-sys-color-primary-container)] text-[10px] font-bold text-[var(--md-sys-color-on-primary-container)] sm:top-2 sm:left-2 sm:size-8 sm:text-xs">
                            {{ mb_substr($person->name, 0, 1) }}
                        </span>
                        <span aria-hidden="true" class="pt-2 text-[clamp(2rem,10vw,5.5rem)] leading-none">
                            {{ $appreciation->sticker->emoji() }}
                        </span>
                    </button>
                @empty
                    <p wire:key="profile-appreciation-empty" class="col-span-full rounded-xl bg-[var(--md-sys-color-surface-container-low)] p-4 text-sm text-[var(--md-sys-color-on-surface-variant)]">
                        {{ $received ? 'هنوز قدردانی دریافت نشده است.' : 'هنوز قدردانی ارسال نشده است.' }}
                    </p>
                @endforelse
            </div>

            {{ $notes->links() }}
        </div>
    @endif
</section>

<button type="button"
        x-on:click.prevent="$store.activityReactionPicker.open('fd{{ $feed->id }}', $el)"
        class="w-10 h-10 md:w-8 md:h-8 rounded-xl flex items-center justify-center transition-all duration-150 bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-secondary-container)] hover:text-[var(--md-sys-color-primary)] active:scale-90"
        title="افزودن واکنش" aria-label="افزودن واکنش">
    <span class="material-symbols-rounded text-[18px]">add_reaction</span>
</button>

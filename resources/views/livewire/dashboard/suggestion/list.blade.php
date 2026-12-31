<x-ui.list-panel title="فهرست پیشنهادها" :count="$this->suggestions->total()"
                 search-placeholder="جستجو با عنوان یا شناسهٔ پیشنهاد…" scroll-id="suggestionsList">
    <x-slot:tools>
        <div class="flex items-center gap-2 md:contents">
            @if($this->canSubmit)
            <x-ui.buttons.form
                class="flex-1 justify-center md:order-1 md:w-full md:flex-none"
                icon="add"
                wire:click="openCreate"
            >
                ایجاد
            </x-ui.buttons.form>
            @endif

            <x-ui.buttons.toggle
                wire:click="setAttentionOnly({{ $this->attentionOnly ? 'false' : 'true' }})"
                :checked="$this->attentionOnly"
                title="در انتظار اقدام من"
                name="suggestion-attention-only"
                class="min-w-0 flex-1 justify-between h-10 md:order-2 md:w-full md:flex-none [&>span]:min-w-0 [&>span]:truncate"
            />
        </div>
    </x-slot:tools>

        @forelse($this->suggestions as $item)
            @php($p = $this->presenter($item))
            @php($stage = $p->stageConfig())
            @php($needsAction = array_key_exists($item->id, $this->attentionIds))

            <div wire:key="s-{{ $item->id }}" data-rf="suggestion-{{ $item->id }}" class="group">
            <x-ui.row-card :title="$item->title" :selected="$selectedId === $item->id" :needs-action="$needsAction"
                badge-key="suggestion-action-badge"
                wire:click="selectSuggestion({{ $item->id }})"
                x-on:keydown.enter.self.prevent="$wire.selectSuggestion({{ $item->id }})"
                x-on:keydown.space.self.prevent="$wire.selectSuggestion({{ $item->id }})"
            >
                <x-slot:head>
                    <span class="min-w-0 truncate text-[11px] font-mono text-[var(--md-sys-color-on-surface-variant)] dir-ltr">
                        {{ $p->serial() }}
                    </span>

                    <div class="flex shrink-0 items-center gap-2">
                        @php([$prioBg, $prioOn, $prioIcon, $prioLabel] = $p->priorityConfig())
                        <x-ui.badge variant="bare" compact class="gap-1 !font-bold {{ 'bg-[var(--md-sys-color-' . $prioBg . ')] text-[var(--md-sys-color-' . $prioOn . ')]' }}"
                                    title="اولویت: {{ $prioLabel }}">
                            <span class="material-symbols-rounded !text-[13px]">{{ $prioIcon }}</span>{{ $prioLabel }}
                        </x-ui.badge>

                        <x-ui.decor.status-pill :color="$stage['color']" :title="$stage['badge_icon'] . ' ' . $stage['label']"/>
                    </div>
                </x-slot:head>

                <x-slot:meta>
                    <span class="flex items-center gap-1 min-w-0">
                        <span class="material-symbols-rounded text-sm">person</span>
                        <span class="truncate">{{ $item->user->name ?? '—' }}</span>
                    </span>

                    <span class="flex items-center gap-1 min-w-0">
                        <span class="material-symbols-rounded text-sm">domain</span>

                        <span class="truncate">
                            {{ $p->showDeptDetails($item,'truncated_deps') }}
                        </span>

                        @if($p->showDeptDetails($item,'deps_count') > 2)
                            <x-ui.badge wire:key="suggestion-dept-overflow" compact variant="info" title="{{ $p->showDeptDetails($item,'all_deps') }}" class="cursor-help shrink-0">
                                {{ convertToPersian($p->showDeptDetails($item,'deps_count') - 2) }}+
                            </x-ui.badge>
                        @endif
                    </span>
                </x-slot:meta>

                <x-slot:footer>
                    <div class="flex items-center gap-3">

                        @if(($item->agree_count ?? 0) > 0)
                            <span wire:key="suggestion-agree-count" class="flex items-center gap-1 text-[var(--md-sys-color-primary)]">
                                <span class="material-symbols-rounded !text-sm font-fill">thumb_up</span>
                                {{ convertToPersian($item->agree_count) }}
                            </span>
                        @endif

                        @if(($item->neutral_count ?? 0) > 0)
                            <span wire:key="suggestion-neutral-count" class="flex items-center gap-1 text-[var(--md-sys-color-secondary)]">
                                <span class="material-symbols-rounded !text-sm font-fill">thumbs_up_down</span>
                                {{ convertToPersian($item->neutral_count) }}
                            </span>
                        @endif

                        @if(($item->disagree_count ?? 0) > 0)
                            <span wire:key="suggestion-disagree-count" class="flex items-center gap-1 text-[var(--md-sys-color-error)]">
                                <span class="material-symbols-rounded !text-sm font-fill">thumb_down</span>
                                {{ convertToPersian($item->disagree_count) }}
                            </span>
                        @endif

                        {{-- DATE --}}
                        <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                            {{ toJalali($item->created_at, 'j F Y') }}
                        </span>
                    </div>

                    <span @click.stop>
                        <x-dashboard.reminder-trigger :for="$item" variant="inline" tooltip-position="top"/>
                    </span>
                </x-slot:footer>
            </x-ui.row-card>
            </div>

        @empty
            <div wire:key="suggestion-list-empty" class="contents">
                <x-ui.empty icon="inbox" title="موردی یافت نشد" variant="list" />
            </div>
        @endforelse

    <x-slot:footer>
    @if($this->suggestions->hasMorePages())
        @if($perPage < 100)
            <x-ui.buttons.load-more page wire:key="suggestion-load-more" action="loadMore" wrapper-class="!py-2"/>
        @else
            <p wire:key="suggestion-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">برای دیدن بقیهٔ پیشنهادها، جستجو را دقیق‌تر کنید</p>
        @endif
    @endif
    </x-slot:footer>

</x-ui.list-panel>

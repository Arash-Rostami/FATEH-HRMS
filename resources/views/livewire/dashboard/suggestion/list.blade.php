<x-ui.forms.card class="!p-0 gap-0 overflow-hidden max-md:max-h-[calc(100vh-15rem)] md:h-[calc(130vh-6rem)] flex flex-col">

    <div class="p-3 flex flex-col gap-3 animate-enter stagger-1">

        <x-ui.title
            icon="format_list_bulleted"
            title="فهرست پیشنهادها"
            count="{{ $this->suggestions->total() }}"
        />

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
                title="فقط نیازمند اقدام من"
                name="suggestion-attention-only"
                class="min-w-0 flex-1 justify-between h-10 md:order-2 md:w-full md:flex-none [&>span]:min-w-0 [&>span]:truncate"
            />
        </div>

        <div class="md:order-3">
            <x-ui.forms.search
                name="search"
                model="search"
                placeholder="جستجو با عنوان یا شناسهٔ پیشنهاد…"
                icon="manage_search"
                :clearable="true"
                class="max-w-md mx-auto"
            />
        </div>
    </div>

    {{-- LIST --}}
    <div class="flex-1 overflow-y-auto p-3 space-y-2" id="suggestionsList">

        @forelse($this->suggestions as $item)
            @php($p = $this->presenter($item))
            @php($stage = $p->stageConfig())
            @php($needsAction = array_key_exists($item->id, $this->attentionIds))

            <div wire:key="s-{{ $item->id }}" data-rf="suggestion-{{ $item->id }}" class="group">
            <div
                role="button" tabindex="0"
                wire:click="selectSuggestion({{ $item->id }})"
                x-on:keydown.enter.prevent="$wire.selectSuggestion({{ $item->id }})"
                x-on:keydown.space.prevent="$wire.selectSuggestion({{ $item->id }})"
                class="relative overflow-hidden w-full text-start rounded-xl p-4 cursor-pointer bg-[var(--md-sys-color-surface-container-highest)]"
            >
                <x-ui.card-bar :active="$selectedId === $item->id || $needsAction" :tone="$needsAction && $selectedId !== $item->id ? 'error' : 'primary'"/>

                @if($needsAction)
                    <div wire:key="suggestion-action-badge" class="absolute top-2 left-3 z-10">
                        <x-ui.notification-badge />
                    </div>
                @endif

                <div class="flex justify-between items-start gap-3 mb-2">
                    <span class="min-w-0 truncate text-[11px] font-mono text-[var(--md-sys-color-on-surface-variant)] dir-ltr">
                        {{ $p->serial() }}
                    </span>

                    <div class="flex shrink-0 items-center gap-2">
                        @php([$prioBg, $prioOn, $prioIcon, $prioLabel] = $p->priorityConfig())
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap flex items-center gap-1 bg-[var(--md-sys-color-{{ $prioBg }})] text-[var(--md-sys-color-{{ $prioOn }})]"
                              title="اولویت: {{ $prioLabel }}">
                            <span class="material-symbols-rounded !text-[13px]">{{ $prioIcon }}</span>{{ $prioLabel }}
                        </span>

                        <x-ui.decor.status-pill :color="$stage['color']" :title="$stage['badge_icon'] . ' ' . $stage['label']"/>
                    </div>
                </div>

                <h3 title="{{ $item->title }}"
                    class="font-bold text-sm mb-2 line-clamp-1 text-[var(--md-sys-color-on-surface)]"
                >
                    {{ $item->title }}
                </h3>

                <div class="flex items-center gap-2 text-[11px]
                            text-[var(--md-sys-color-on-surface-variant)] mb-3">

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
                </div>

                <div class="flex justify-between items-center pt-2
                            border-t border-[var(--md-sys-color-outline-variant)]/50 text-xs">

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
                </div>

            </div>
            </div>

        @empty
            <div wire:key="suggestion-list-empty" class="contents">
                <x-ui.empty icon="inbox" title="موردی یافت نشد" variant="list" />
            </div>
        @endforelse

        <div wire:loading wire:target="search" class="p-4 flex justify-center">
            <x-ui.loaders.spin-badge text="در حال جستجو…"/>
        </div>

    </div>

    @if($this->suggestions->hasMorePages())
        @if($perPage < 100)
            <x-ui.buttons.load-more page wire:key="suggestion-load-more" action="loadMore" />
        @else
            <p wire:key="suggestion-cap-hint" class="py-4 text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">برای دیدن بقیهٔ پیشنهادها، جستجو را دقیق‌تر کنید</p>
        @endif
    @endif

</x-ui.forms.card>

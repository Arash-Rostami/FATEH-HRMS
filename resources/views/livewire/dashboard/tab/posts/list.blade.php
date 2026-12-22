<section class="flex-1 min-w-0 lg:h-full lg:overflow-y-auto custom-scrollbar pr-1 pl-1 lg:pb-20">
    <x-ui.title icon="feed" title="تازه‌ترین‌ها"/>

    <div class="space-y-3">
        @foreach($this->pins as $pin)
            @php($row = $presenter->row($pin, $this->seenIds, $this->unreadIds, $this->selectedPostId))
            <article wire:key="post-list-pin-{{ $pin->id }}" data-rf="posts-{{ $pin->id }}"
                @click="$dispatch('select-post', { id: {{ $pin->id }} })"
                class="{{ $row['listHalo'] }} flex items-center gap-4 p-3 bg-[var(--md-sys-color-surface)] hover:bg-[var(--md-sys-color-surface)] rounded-2xl shadow-sm transition-all duration-300 group relative overflow-hidden cursor-pointer">
                <x-ui.card-bar active-expr="panelOpen && {{ $row['selectedExpr'] }}"/>
                <div class="shrink-0 w-16 h-16 rounded-lg overflow-hidden bg-[var(--md-sys-color-surface-variant)] relative">
                    <img src="{{ $pin->image_url }}" alt="{{ superClean($pin->title, 200) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                    <x-ui.badge variant="secondary" compact class="absolute top-1 right-1 gap-0.5">
                        <span class="material-symbols-rounded text-[11px] leading-none">keep</span>
                        <span class="font-bold">سنجاق</span>
                    </x-ui.badge>
                </div>
                <div class="flex-grow min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] truncate group-hover:text-[var(--md-sys-color-primary)] transition-colors">{{ superClean($pin->title, 100) }}</h4>
                        @if($row['isFresh'])
                            <span class="material-symbols-rounded text-[14px] {{ $row['seenColor'] }}">{{ $row['seenIcon'] }}</span>
                        @endif
                    </div>
                    <p class="text-xs leading-relaxed text-[var(--md-sys-color-on-surface-variant)] line-clamp-1 text-justify mb-2">{{ superClean($pin->body, 120) }}</p>
                    <div class="flex items-center gap-3 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                        <span class="inline-flex items-center gap-1"><span class="material-symbols-rounded text-[14px] leading-none">calendar_today</span><span dir="rtl">{{ toJalali($pin->created_at, 'j F Y') }}</span></span>
                        <span class="inline-flex items-center gap-1"><span class="material-symbols-rounded text-[14px] leading-none">person</span>{{ $presenter->authorName($pin) }}</span>
                    </div>
                </div>
                <span class="material-symbols-rounded text-[var(--md-sys-color-on-surface-variant)] group-hover:text-[var(--md-sys-color-primary)] transition-colors flip-rtl shrink-0">arrow_left_alt</span>
            </article>
        @endforeach

        @if($this->posts->isNotEmpty())
            @foreach($this->posts as $post)
                @php($row = $presenter->row($post, $this->seenIds, $this->unreadIds, $this->selectedPostId))
                <article wire:key="post-list-{{ $post->id }}" data-rf="posts-{{ $post->id }}"
                    x-show="!onlySaved || $store.pinned.isPinned({{ $post->id }}, 'post')"
                    @click="$dispatch('select-post', { id: {{ $post->id }} })"
                    class="{{ $row['listHalo'] }} flex items-center gap-4 p-3 bg-[var(--md-sys-color-surface)] hover:bg-[var(--md-sys-color-surface)] rounded-2xl shadow-sm transition-all duration-300 group relative overflow-hidden cursor-pointer">
                    <x-ui.card-bar active-expr="panelOpen && {{ $row['selectedExpr'] }}"/>
                    <div class="shrink-0 w-16 h-16 rounded-lg overflow-hidden bg-[var(--md-sys-color-surface-variant)]">
                        <img src="{{ $post->image_url }}" alt="{{ superClean($post->title, 200) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                    </div>
                    <div class="flex-grow min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] truncate group-hover:text-[var(--md-sys-color-primary)] transition-colors">{{ superClean($post->title, 100) }}</h4>
                            @if($row['isFresh'])
                                <span class="material-symbols-rounded text-[14px] {{ $row['seenColor'] }}">{{ $row['seenIcon'] }}</span>
                            @endif
                        </div>
                        <p class="text-xs leading-relaxed text-[var(--md-sys-color-on-surface-variant)] line-clamp-1 text-justify mb-2">{{ superClean($post->body, 120) }}</p>
                        <div class="flex items-center gap-3 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">
                            <span class="inline-flex items-center gap-1"><span class="material-symbols-rounded text-[14px] leading-none">calendar_today</span><span dir="rtl">{{ toJalali($post->created_at, 'j F Y') }}</span></span>
                            <span class="inline-flex items-center gap-1"><span class="material-symbols-rounded text-[14px] leading-none">person</span>{{ $presenter->authorName($post) }}</span>
                        </div>
                    </div>
                    <x-ui.buttons.bookmark :id="$post->id" scope="post" class="shrink-0"/>
                    <span class="material-symbols-rounded text-[var(--md-sys-color-on-surface-variant)] group-hover:text-[var(--md-sys-color-primary)] transition-colors flip-rtl shrink-0">arrow_left_alt</span>
                </article>
            @endforeach
        @elseif($this->pins->isEmpty() && $search !== '')
            <div wire:key="posts-search-empty-list" class="contents">
                <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" variant="search" />
            </div>
        @elseif($this->pins->isEmpty())
            <div wire:key="posts-empty-list">
                <x-ui.empty icon="feed" title="هیچ اعلانی یافت نشد." variant="list" />
            </div>
        @endif
    </div>

    @if($this->hasMorePosts)
        <x-ui.buttons.load-more
            page
            wire:key="posts-list-load-more"
            x-show="!onlySaved || !$store.pinned.isEmpty('post')"
            action="loadMore"
        />
    @endif
</section>
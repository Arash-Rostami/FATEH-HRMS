<x-ui.forms.filters
    searchModel="search"
    activeCondition="this.$wire.get('activeFilter') !== 'all' || this.$wire.get('activeClassifier') !== 'all' || this.$wire.get('skillId') !== null || this.$wire.get('mentorOnly')"
    clearAction="this.$wire.set('activeFilter', 'all'); this.$wire.set('activeClassifier', 'all'); this.$wire.set('search', ''); this.$wire.set('skillId', null); this.$wire.set('skillSearch', ''); this.$wire.set('mentorOnly', false);"
    filterTitle="وضعیت حضور"
    placeholder="جستجو..."
    open="{{false}}"
>

    @php($chips = $statusPresenter->filterChips($this->stats, $this->skillCandidates, $this->classifierGroups))
    <div class="w-full justify-start scale-[0.8] md:scale-[1.0]">
        <x-ui.buttons.tab-selector :bare="true" :tabs="$chips['presence']" :button-base-class="$chips['base']" :button-active-class="$chips['on']" :button-inactive-class="$chips['off']" icon-base-class="material-symbols-rounded text-[18px]"/>
    </div>

    <div class="flex flex-col gap-3 mt-3 pt-3 border-t border-[var(--md-sys-color-outline-variant)]/30" dir="rtl">
        <span class="flex items-center gap-1.5 text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[15px]">workspace_premium</span>
            جستجوی مهارت
        </span>

        <div class="flex flex-wrap items-center gap-2">
            <div class="flex-1 min-w-[180px]">
                <x-ui.forms.search model="skillSearch" name="skillSearch" placeholder="نام مهارت..." dir="rtl" :maximizable="false" wire:keydown.enter="searchSkill"/>
            </div>

            @if($this->selectedSkill)
                <div wire:key="status-skill-selected" class="contents">
                    <span class="flex items-center gap-1.5 h-8 pr-3 pl-1.5 rounded-lg text-sm font-medium bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                        <span class="material-symbols-rounded text-[15px]">workspace_premium</span>
                        {{ $this->selectedSkill->name }}
                        <x-ui.buttons.form variant="ghost" size="sm-icon" icon="close" title="حذف فیلتر مهارت" wire:click="clearSkillFilter"/>
                    </span>

                    <x-ui.buttons.toggle alpine alpine-state="$wire.mentorOnly" title="آماده راهنمایی" bordered @click="$wire.set('mentorOnly', !$wire.mentorOnly)"/>
                </div>
            @endif
        </div>

        @if($this->skillCandidates->isNotEmpty())
            <div wire:key="status-skill-suggestions" class="flex flex-col gap-1.5">
                <span class="flex items-center gap-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]/80">
                    <span class="material-symbols-rounded text-[13px] text-[var(--ai-color)]">auto_awesome</span>
                    پیشنهادها
                </span>
                <x-ui.buttons.tab-selector :bare="true" :tabs="$chips['skills']" :button-base-class="$chips['suggestion']" :button-active-class="$chips['suggestionOn']" :button-inactive-class="$chips['suggestionOff']" icon-base-class="material-symbols-rounded text-[16px]"/>
            </div>
        @endif
    </div>

    @if($this->classifierGroups)
        <div wire:key="status-filters-classifiers" class="flex flex-col gap-3 mt-3 pt-3 border-t border-[var(--md-sys-color-outline-variant)]/30">
            <x-ui.buttons.tab-selector :bare="true" :tabs="$chips['classifierAll']" :button-base-class="$chips['base']" :button-active-class="$chips['on']" :button-inactive-class="$chips['off']" icon-base-class="material-symbols-rounded text-[18px]"/>

            @foreach($chips['classifiers'] as $group)
                <div class="flex flex-col gap-2">
                    <span class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $group['label'] }}</span>
                    <div class="w-full justify-start scale-[0.8] md:scale-[1.0]">
                        <x-ui.buttons.tab-selector :bare="true" :tabs="$group['tabs']" :button-base-class="$chips['base']" :button-active-class="$chips['on']" :button-inactive-class="$chips['off']" icon-base-class="material-symbols-rounded text-[18px]"/>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-ui.forms.filters>

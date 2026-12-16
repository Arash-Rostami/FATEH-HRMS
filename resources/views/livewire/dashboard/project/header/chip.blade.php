<span class="inline-flex {{ isset($chipClass) ? $chipClass.' ' : '' }}items-center gap-0.5 rounded-lg px-2 py-0.5 text-[10px] font-bold {{ $chip['classes'] }}">
    <span class="material-symbols-rounded text-[11px]">{{ $chip['icon'] }}</span>
    <span>{{ $chip['text'] }}</span>
</span>

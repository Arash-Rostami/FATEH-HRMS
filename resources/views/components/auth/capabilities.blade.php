@inject('capabilities', \App\Livewire\Auth\Presentation\LoginCapabilitiesPresenter::class)
@php(['items' => $items, 'repeat' => $repeat] = $capabilities->ticker())

@if($items)
    <div dir="ltr" wire:ignore wire:key="login-capabilities" role="group" aria-label="امکانات هوشمند برنامه"
         {{ $attributes->merge(['class' => 'group/tick relative overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_12%,#000_88%,transparent)] motion-reduce:[mask-image:none]']) }}>
        <div style="animation-duration:80s;animation-direction:reverse;animation-iteration-count:infinite" class="flex w-max animate-ticker motion-reduce:w-auto motion-reduce:flex-wrap motion-reduce:justify-center motion-reduce:gap-y-2 motion-reduce:!animate-none group-hover/tick:[animation-play-state:paused]">
            @foreach([false, true] as $copy)
                <div @if($copy) aria-hidden="true" @endif class="flex shrink-0 items-center gap-10 pe-10 {{ $copy ? 'motion-reduce:hidden' : 'motion-reduce:shrink motion-reduce:flex-wrap motion-reduce:justify-center motion-reduce:gap-y-2 motion-reduce:pe-0' }}">
                    @for($r = 0; $r < $repeat; $r++)
                        @foreach($items as $item)
                            <span dir="rtl" title="{{ $item['label'] }}" @if($copy || $r > 0) aria-hidden="true" @else aria-label="{{ $item['label'] }}" role="img" @endif class="inline-flex cursor-default {{ $r > 0 ? 'motion-reduce:hidden' : '' }} {{ $item['ai'] ? 'text-[color-mix(in_srgb,var(--ai-color)_55%,white)] opacity-80' : 'text-white opacity-60' }} transition-opacity duration-200 hover:!opacity-100">
                                <span class="material-symbols-rounded text-[18px] leading-none">{{ $item['icon'] }}</span>
                            </span>
                        @endforeach
                    @endfor
                </div>
            @endforeach
        </div>
    </div>
@endif

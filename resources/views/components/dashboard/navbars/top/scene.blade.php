@props(['scene'])

@inject('presenter', \App\Livewire\Dashboard\Navbar\Presentation\HeaderScenePresenter::class)

<div wire:ignore aria-hidden="true"
     class="header-scene {{ $scene }} fixed -top-[60px] lg:-top-[80px] inset-x-0 h-[60px] lg:h-[80px] overflow-hidden pointer-events-none z-0 print:hidden">
    @foreach(range(1, 12) as $i)
        <span class="scene-raindrop"></span>
    @endforeach
    @foreach(range(1, 16) as $i)
        <span class="scene-snowflake"></span>
    @endforeach
    <span class="scene-cloud"></span>
    <span class="scene-cloud"></span>
    <span class="scene-lightning"></span>
    <svg width="0" height="0" class="absolute" focusable="false">
        <filter id="scene-cloud-edge" x="-15%" y="-30%" width="130%" height="160%">
            <feTurbulence type="fractalNoise" baseFrequency="0.035 0.06" numOctaves="3" seed="7" result="n"/>
            <feDisplacementMap in="SourceGraphic" in2="n" scale="8" xChannelSelector="R" yChannelSelector="G" result="d"/>
            <feGaussianBlur in="d" stdDeviation="0.8"/>
        </filter>
    </svg>
    <svg class="scene-garland" viewBox="0 0 1200 80" preserveAspectRatio="none" focusable="false">
        <path vector-effect="non-scaling-stroke" d="{{ $presenter->garland() }}"/>
    </svg>
    @foreach($presenter->slots() as $slot)
        <span class="{{ $slot['class'] }}" style="{{ $slot['style'] }}"></span>
    @endforeach
    <span class="scene-glow"></span>
    @foreach($presenter->props() as $class => $src)
        <img class="{{ $class }}" loading="lazy" src="{{ $src }}" alt="">
    @endforeach
    @foreach($presenter->particles() as $style)
        <span class="scene-particle" style="{{ $style }}"></span>
    @endforeach
    <span class="scene-sun"></span>
    <span class="scene-grass"></span>
    <span class="scene-flowers" style="background-image: url('{{ $presenter->flowers() }}')"></span>
    @foreach($presenter->figures() as $class => $src)
        <img class="{{ $class }}" loading="lazy" src="{{ $src }}" alt="">
    @endforeach
    @if($year = $presenter->newYear())
        <b class="scene-newyear-text" dir="ltr"><small>Happy New Year</small><i>{{ $year }}</i></b>
    @endif
</div>

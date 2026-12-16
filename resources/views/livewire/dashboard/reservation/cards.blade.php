@if($this->resources->isEmpty())
    <div wire:key="reservation-empty-resources" class="mt-6">
        <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="برای دیدن گزینه‌های رزرو، تاریخ یا فیلترها را تغییر دهید." variant="list" watermark="event_busy" />
    </div>
@else
    <div wire:key="reservation-resources-grid"
         class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 md:gap-6 w-full">

        @foreach($this->resources as $resource)
            @include('livewire.dashboard.reservation.image', ['cardIndex' => $loop->index])
        @endforeach
    </div>

    @if($this->totalResources > count($this->resources))
        <x-ui.buttons.load-more page wrapper-class="relative z-1" wire:key="reservation-load-more" action="loadMoreResources" />
    @endif
@endif

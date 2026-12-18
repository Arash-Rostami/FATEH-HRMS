@props(['activeTab', 'direction' => 'up', 'currentTab'])

<main class="flex-1 flex flex-col lg:flex-row relative overflow-hidden"
      x-data="{
          show: false,
          activeTab: @js($activeTab),
          direction: @js($direction),
          init() {
              this.show = true;
              window.scrollTo({ top: 0, behavior: 'smooth' });
              $watch('activeTab', (value) => {
                  this.show = false;
                  setTimeout(() => {
                      this.show = true;
                      window.scrollTo({ top: 0, behavior: 'instant' });
                  }, 25);
              });
          }
      }">

    <div class="relative w-full h-auto flex flex-col overflow-y-auto custom-scrollbar p-4 md:p-6 lg:p-8 pb-12"
         x-show="show"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">


        <livewire:dynamic-component
            :component="$currentTab['component']"
            :key="$activeTab"
        />
    </div>
</main>

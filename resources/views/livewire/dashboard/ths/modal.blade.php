@if($selectedTicket)
    <template wire:key="ths-modal" x-teleport="body">
        <div x-data="thsModal()" x-layer="$wire.selectedTicket" x-layer-close="closeModal()"
             x-on:keydown.escape.window="onEscape()"
             x-on:keydown.window="onKey($event)"
             x-cloak>

            <div class="fixed inset-0 z-[100] flex items-start sm:items-center justify-center pt-[10vh] px-4 pb-4 sm:p-6"
                 x-show="shown && !isClosing"
                 x-transition:enter="animate-slide-down"
                 x-transition:leave="animate-slide-down-out"
                 x-on:click.self="if (!max) closeModal()"
                 :class="max ? 'dialog-fx' : 'dialog-fx bg-[var(--md-sys-color-primary)]/60'"
                 dir="rtl">

                <x-ui.modals.max-backdrop/>

                <div class="relative z-10 isolate w-full max-w-4xl max-h-[90vh] rounded-2xl bg-[var(--md-sys-color-surface)] sm:min-h-[min(760px,85vh)] modal-lift overflow-hidden flex flex-col max-sm:h-[84dvh] max-sm:max-h-none"
                     :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving, 'dialog-card': cardFx }"
                     :style="dragY ? { transform: 'translateY(' + dragY + 'px)', transition: 'none' } : null"
                     x-on:click="if (!$event.target.closest('[data-fancybox]')) $event.stopPropagation()"
                     role="dialog"
                     tabindex="-1"
                     aria-modal="true"
                     aria-labelledby="ths-modal-title">

                    @include('livewire.dashboard.ths.modal.header')

                    <div class="flex-1 min-h-0 relative flex bg-[var(--md-sys-color-surface-container-low)]">
                        <div data-ths-pane class="flex-1 min-w-0 min-h-0 overflow-y-auto overscroll-contain custom-scrollbar">
                            <div wire:loading.remove wire:target="switchTab('response')" class="min-h-full flex flex-col">
                                @if($modalTab === 'request')
                                    <div wire:key="ths-modal-request"
                                         class="p-4 sm:p-5 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:pb-5 space-y-3"
                                         x-data
                                         x-show="true"
                                         x-transition:enter="motion-safe:transition motion-safe:ease-out motion-safe:duration-300"
                                         x-transition:enter-start="opacity-0 translate-y-2"
                                         x-transition:enter-end="opacity-100 translate-y-0">
                                        @include('livewire.dashboard.ths.modal.request')
                                    </div>
                                @endif

                                @if($modalTab === 'response')
                                    <div wire:key="ths-modal-response" class="flex-1 flex flex-col">
                                        <livewire:dashboard.ths.workspace :ticket-id="$selectedTicket['id']" :key="'ticket-workspace-'.$selectedTicket['id']" />
                                    </div>
                                @endif
                            </div>

                            <div wire:loading.flex wire:target="switchTab('response')" class="flex-col gap-2 p-4 sm:p-6" role="status" aria-label="در حال بارگذاری گفتگو">
                                <x-ui.loaders.skeleton.bar height="h-11"/>
                                <x-ui.loaders.skeleton.avatar-row class="max-w-[60%]"/>
                                <x-ui.loaders.skeleton.avatar-row class="max-w-[45%] self-end flex-row-reverse"/>
                                <x-ui.loaders.skeleton.avatar-row class="max-w-[70%]"/>
                                <x-ui.loaders.skeleton.avatar-row class="max-w-[40%] self-end flex-row-reverse"/>
                                <x-ui.loaders.skeleton.bar height="h-14" class="mt-auto"/>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
@endif

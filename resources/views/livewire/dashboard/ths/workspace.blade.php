<div class="relative flex-1 flex flex-col"
     x-data="{ dragging: 0 }"
     x-on:confirmation-confirmed.window="{{ confirmDialogListener(['closeTicket' => false, 'withdrawTicket' => false, 'releaseTicket' => false, 'rerouteTicket' => false]) }}"
     @if($this->canReply)
         x-on:dragenter.prevent="dragging++"
         x-on:dragover.prevent
         x-on:dragleave="dragging = Math.max(0, dragging - 1)"
         x-on:drop.prevent="dragging = 0; if ($event.dataTransfer?.files?.length) $dispatch('attach-drop', { model: 'replyForm.files', files: $event.dataTransfer.files })"
     @endif>
    @if($this->ticket)
        <div wire:key="ths-workspace-ticket" class="contents">
            <div class="flex-1 flex flex-col gap-3 p-4 sm:p-5">
                @if($embedded)
                    <div wire:key="ths-workspace-tools-embedded" class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4">
                        @include('livewire.dashboard.ths.workspace.action-bar')
                    </div>
                @else
                    <x-ui.tools-panel wire:key="ths-workspace-tools" icon="tune" title="اقدام‌ها و مشخصات تیکت"
                                      hint="تعیین مسئول، ارجاع، مشخصات، زمان‌بندی و پیوست‌ها"
                                      hint-short="اقدام‌ها، مشخصات و پیوست‌ها"
                                      class="!overflow-visible [&>div:first-child]:rounded-t-2xl">
                        @include('livewire.dashboard.ths.workspace.action-bar')
                        @if($this->info)
                            @include('livewire.dashboard.ths.modal.specs', ['info' => $this->info, 'withFiles' => true])
                        @endif
                    </x-ui.tools-panel>
                @endif

                @php $lastDay = null; @endphp
                <div id="ths-reply-thread"
                     x-data
                     x-init="$nextTick(() => { const pane = $el.closest('[data-ths-pane]'); if (pane) pane.scrollTop = pane.scrollHeight })"
                     wire:loading.class="opacity-60"
                     wire:target="postReply"
                     class="flex flex-col gap-3 transition-opacity max-sm:min-h-[40vh]">
                    @forelse($this->ticket->replies as $reply)
                        @php
                            $day = $reply->created_at?->toDateString();
                            $kind = $presenter->replyKind($reply);
                        @endphp
                        @if($day !== $lastDay)
                            @php $lastDay = $day; @endphp
                            @include('livewire.dashboard.ths.workspace.day-separator', ['date' => $reply->created_at, 'dayKey' => $day])
                        @endif
                        @if($kind === 'reply')
                            @include('livewire.dashboard.ths.workspace.reply-bubble', ['reply' => $reply, 'animateIn' => $loop->last])
                        @else
                            @include('livewire.dashboard.ths.workspace.system-entry', ['reply' => $reply, 'kind' => $kind])
                        @endif
                    @empty
                        <div wire:key="ths-replies-empty" class="contents">
                            <x-ui.empty icon="forum" title="هنوز پاسخی برای این تیکت ثبت نشده است" :description="$this->canReply ? 'اولین پیام را شما بنویسید.' : null"/>
                        </div>
                    @endforelse
                </div>

            </div>

            <div class="sticky bottom-0 z-10 mt-auto flex flex-col">
                @include('livewire.dashboard.ths.workspace.closing')

                @if($this->canReply)
                    @include('livewire.dashboard.ths.workspace.composer')
                @elseif($this->ticket->status === 'closed')
                    <p wire:key="ths-reply-closed"
                       class="flex items-center justify-center gap-1.5 px-4 sm:px-5 pt-3.5 pb-[calc(0.875rem+env(safe-area-inset-bottom))] bg-[var(--md-sys-color-surface)] text-[11px] text-center italic opacity-75 text-[var(--md-sys-color-on-surface-variant)]">
                        <span class="material-symbols-rounded text-[14px]">lock</span>
                        {{ $this->ticket->action_result === \App\Models\Ticket::WITHDRAWN_RESULT ? 'این تیکت لغو شده و امکان ارسال پاسخ جدید وجود ندارد.' : 'این تیکت بسته شده و امکان ارسال پاسخ جدید وجود ندارد.' }}
                    </p>
                @endif
            </div>

            @if($this->canReply)
                <div wire:key="ths-drop-overlay" x-show="dragging > 0" x-cloak
                     class="pointer-events-none absolute inset-2 z-20 grid place-items-center rounded-2xl border-2 border-dashed border-[var(--md-sys-color-primary)] bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_75%,transparent)] text-[var(--md-sys-color-on-primary-container)] text-sm font-bold text-center">
                    <span class="flex flex-col items-center gap-2">
                        <span class="material-symbols-rounded text-[40px]">upload_file</span>
                        فایل‌ها را اینجا رها کنید
                    </span>
                </div>
            @endif
        </div>
    @endif
</div>

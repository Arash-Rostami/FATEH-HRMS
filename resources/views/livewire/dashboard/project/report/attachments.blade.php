@if(count($attachments))
    @php($totalCount = collect($attachments)->sum(fn($group) => count($group['attachments'])))
    <div wire:key="report-attachments" class="flex flex-col gap-2">
        <span class="flex items-center gap-1.5 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[16px]" aria-hidden="true">attach_file</span>
            پیوست‌ها ({{ convertToPersian($totalCount) }})
        </span>
        <div class="flex flex-wrap gap-2">
            @foreach($attachments as $group)
                @foreach($group['attachments'] as $attachment)
                    @php($isImage = $projectPresenter->isImage($attachment['mime'] ?? null))
                    @php($fileIcon = $dmsPresenter->extensionIcon(pathinfo($attachment['path'] ?? '', PATHINFO_EXTENSION)))
                    <div class="flex flex-col gap-1 w-[calc(50%-0.25rem)] md:w-40 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-2">
                        @if($isImage)
                            <a href="{{ rtrim(asset('storage'), '/') }}/{{ $attachment['path'] }}" data-fancybox="report-task-{{ $group['task_id'] }}-attachments" data-caption="{{ $attachment['name'] ?? '' }}"
                               class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-primary)] truncate">
                                <img src="{{ rtrim(asset('storage'), '/') }}/{{ $attachment['path'] }}" class="w-5 h-5 rounded object-cover shrink-0" alt="">
                                <span class="truncate">{{ $attachment['name'] ?? basename($attachment['path']) }}</span>
                            </a>
                        @else
                            <a href="{{ rtrim(asset('storage'), '/') }}/{{ $attachment['path'] }}" target="_blank"
                               class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-primary)] truncate">
                                <span class="material-symbols-rounded text-[14px] {{ $fileIcon['text'] }}">{{ $fileIcon['icon'] }}</span>
                                <span class="truncate">{{ $attachment['name'] ?? basename($attachment['path']) }}</span>
                            </a>
                        @endif
                        <a href="{{ route('tasks', ['open' => $group['task_id']]) }}" wire:navigate dir="auto"
                           class="text-[10px] text-[var(--md-sys-color-on-surface-variant)] truncate hover:text-[var(--md-sys-color-primary)] hover:underline">
                            {{ superClean($group['task_title']) }}
                        </a>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
@endif

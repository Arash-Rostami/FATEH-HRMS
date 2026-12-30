<div class="flex flex-col gap-3">
    <x-ui.title icon="table_rows" :title="$label" :mark="$mark" :wrap="true" :flush="true"/>

    @foreach($this->form->answers[$field['key']] ?? [] as $rowId => $cells)
        <div wire:key="form-row-{{ $field['key'] }}-{{ $rowId }}" class="flex flex-col gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">ردیف {{ convertToPersian($loop->iteration) }}</span>
                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="delete" title="حذف ردیف" aria-label="حذف ردیف" loading="removeRow"
                                   x-on:click="{{ confirmDialog('removeRow', 'حذف ردیف', 'ردیف و فایل‌های آن حذف می‌شود. مطمئن هستید؟', [$field['key'], (string) $rowId], 'dispatch', 'danger') }}" x-bind:disabled="uploading > 0"/>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($field['fields'] as $child)
                    @if(($visible["{$field['key']}.{$rowId}.{$child['key']}"] ?? false) && $child['type'] !== 'prefilled')
                        @include('livewire.dashboard.form.field', ['field' => $child, 'spot' => "{$field['key']}.{$rowId}.{$child['key']}"])
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach

    @error($path)
    <p wire:key="form-rows-error-{{ $field['key'] }}" class="flex items-center gap-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
        <span class="material-symbols-rounded text-[14px]">error</span>
        {{ $message }}
    </p>
    @enderror

    <div class="flex">
        <x-ui.buttons.form variant="tonal" icon="add" loading="addRow" wire:click="addRow('{{ $field['key'] }}')">افزودن ردیف</x-ui.buttons.form>
    </div>
</div>

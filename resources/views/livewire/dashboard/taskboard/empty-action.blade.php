<x-ui.buttons.form variant="tonal" size="sm" :icon="$action['icon']" wire:key="{{ $kp }}-empty-action" x-on:click="{{ $action['click'] }}">{{ $action['label'] }}</x-ui.buttons.form>

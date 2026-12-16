<x-ui.tools-panel wire:key="profile-sign-code" x-on:confirmation-confirmed.window="{{ confirmDialogListener(['clearSignCode' => false]) }}" title="{{ __('resources/correspondence/strings.profile.sign_code_section') }}" icon="key_vertical" class="w-full">
    <x-slot:actions>
        <x-ui.badge compact :variant="$this->hasSignCode ? 'info' : 'neutral'">
            {{ $this->hasSignCode ? __('resources/correspondence/strings.profile.sign_code_set') : __('resources/correspondence/strings.profile.sign_code_unset') }}
        </x-ui.badge>
    </x-slot:actions>

        <p class="text-xs leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">
            {{ __('resources/correspondence/strings.profile.sign_code_hint', ['min' => convertToPersian(config('ai.correspondence.sign_code_min_length', 6))]) }}
        </p>

        @if($this->hasSignCode)
            <div wire:key="profile-sign-code-set" class="space-y-4">
                <x-ui.forms.input
                    type="password"
                    name="signCodeMask"
                    value="••••••••••••"
                    disabled
                    label="{{ __('resources/correspondence/strings.profile.sign_code_label') }}"
                    icon="key_vertical"
                />

                <div class="flex justify-end pt-2">
                    <x-ui.buttons.form
                        type="button"
                        variant="danger"
                        icon="delete"
                        loading="clearSignCode"
                        x-on:click="{{ confirmDialog('clearSignCode', __('resources/correspondence/strings.profile.sign_code_clear'), __('resources/correspondence/strings.profile.sign_code_clear_confirm'), null, 'dispatch', 'danger') }}"
                    >
                        {{ __('resources/correspondence/strings.profile.sign_code_clear') }}
                    </x-ui.buttons.form>
                </div>
            </div>
        @else
        <form wire:key="profile-sign-code-form" wire:submit.prevent="saveSignCode" class="space-y-4">
            <x-ui.forms.input
                type="password"
                wire:model="signCodeForm.current_password"
                name="signCodeForm.current_password"
                autocomplete="current-password"
                label="{{ __('resources/correspondence/strings.profile.sign_code_password_label') }}"
                icon="lock"
                mark
            />

            <x-ui.forms.input
                type="password"
                wire:model="signCodeForm.code"
                name="signCodeForm.code"
                autocomplete="new-password"
                label="{{ __('resources/correspondence/strings.profile.sign_code_label') }}"
                icon="key_vertical"
                mark
            />

            <div class="flex items-center justify-between gap-2 pt-2">
                <div wire:key="profile-sign-code-save" class="ms-auto">
                    <x-ui.buttons.form
                        type="submit"
                        variant="tonal"
                        loading="saveSignCode"
                        loading-text="در حال ذخیره..."
                        icon="task_alt"
                    >
                        {{ __('resources/correspondence/strings.profile.sign_code_save') }}
                    </x-ui.buttons.form>
                </div>
            </div>
        </form>
        @endif
</x-ui.tools-panel>

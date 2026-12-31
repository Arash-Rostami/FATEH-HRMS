@use('App\Livewire\Dashboard\Form\Actions\StoreFormFileAction')
@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')
@use('Illuminate\Support\Arr')
@php($path = "form.answers.{$spot}")
@php($type = $field['type'])
@php($mark = !empty($field['required']))
@php($label = $field['label'])
@php($referenced = isset($references[$field['key']]))
@php($options = array_column($field['options'] ?? [], 'label', 'key'))
@php($hint = isset($field['min'], $field['max']) ? 'از ' . convertToPersian($field['min']) . ' تا ' . convertToPersian($field['max']) : null)
@php($half = ($field['width'] ?? 'full') === 'half' && !in_array($type, ['rows', 'heading'], true))
@php($buttons = $half && $type === 'boolean')

<div wire:key="form-field-{{ $spot }}"
     @class(['min-w-0 flex flex-col', 'lg:col-span-2' => !$half, '[&_.md3-input-group>p]:mb-0 [&_.md3-radio_label]:min-h-[34px]' => $buttons])
     @if(in_array($type, ['scale', 'boolean', 'rows', 'person'], true) || (in_array($type, ['choice', 'multi_choice'], true) && count($options) <= 8)) id="{{ $path }}" tabindex="-1" @endif
     @if($referenced && $type !== 'rows') x-on:change="changed($event, '{{ $path }}', '{{ $type }}')" @endif>
    @isset($numbers[$spot])
        <div wire:key="form-number-{{ $spot }}" class="flex items-center gap-2">
            <x-ui.badge>{{ convertToPersian($numbers[$spot] + 1) }}</x-ui.badge>
            <span class="h-px flex-1 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]" aria-hidden="true"></span>
        </div>
    @endisset

    <div wire:key="form-control-{{ $spot }}" @class(['my-auto', 'pt-2' => in_array($type, ['date', 'file', 'rows'], true)])>
    @switch($type)
        @case('heading')
            <x-ui.title icon="title" :title="$label" :wrap="true" :flush="true"/>
            @break

        @case('note')
            <x-ui.notice-card icon="info" class="!bg-[var(--md-sys-color-surface-container-highest)] !shadow-none">
                <p class="text-sm text-[var(--md-sys-color-on-surface)] whitespace-pre-wrap">{{ $label }}</p>
            </x-ui.notice-card>
            @break

        @case('long_text')
            <x-ui.forms.textarea :label="$label" :name="$path" :mark="$mark" wire:model="{{ $path }}" rows="4"/>
            @break

        @case('choice')
            @if(count($options) > 8)
                <div wire:key="form-choice-list-{{ $spot }}" class="contents">
                    <x-ui.forms.select :label="$label" :name="$path" :mark="$mark" wire:model="{{ $path }}">
                        <option value="">—</option>
                        @foreach($options as $value => $text)
                            <option value="{{ $value }}">{{ $text }}</option>
                        @endforeach
                    </x-ui.forms.select>
                </div>
            @else
                <div wire:key="form-choice-radio-{{ $spot }}" class="contents">
                    <x-ui.forms.radio :label="$label" :name="$path" :mark="$mark" :options="$options" wire:model="{{ $path }}"/>
                </div>
            @endif
            @break

        @case('boolean')
            <x-ui.forms.radio :label="$label" :name="$path" :mark="$mark" wire:model="{{ $path }}"
                              :options="[1 => __('resources/form/strings.yes'), 0 => __('resources/form/strings.no')]"/>
            @break

        @case('scale')
            <x-ui.forms.radio :label="$label" :name="$path" :mark="$mark" wire:model="{{ $path }}"
                              :options="FormPresenter::scale()"/>
            @break

        @case('multi_choice')
            <div wire:key="form-multi-{{ $spot }}" class="w-full md3-input-group">
                <p class="px-1 mb-1.5 text-xs font-medium {{ $errors->has($path) ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface-variant)]' }}">{{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</p>
                @if(count($options) <= 8)
                    <div wire:key="form-checks-{{ $spot }}" class="md3-input flex flex-col items-stretch gap-1 py-2 {{ $errors->has($path) ? 'md3-input-error' : '' }}">
                        @foreach($options as $value => $text)
                            <label class="group/cb flex items-start gap-2 min-h-10 py-2.5 cursor-pointer text-sm text-[var(--md-sys-color-on-surface)]">
                                <x-ui.forms.checkbox wire:model="{{ $path }}" :value="$value"/>
                                <span>{{ $text }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <x-dashboard.member-picker wire:key="form-picker-{{ $spot }}" :model="$path" :mark="$mark" icon="sell" :avatars="false" :collapsed="false"
                                               :candidates="FormPresenter::candidates($options)"
                                               placeholder="جستجوی گزینه..." :list-label="$label" no-result="گزینه‌ای یافت نشد" empty-title="گزینه‌ای وجود ندارد"/>
                @endif
            </div>
            @error($path)
            <p wire:key="form-picker-error-{{ $spot }}" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
                <span class="material-symbols-rounded text-[14px]">error</span>
                {{ $message }}
            </p>
            @enderror
            @break

        @case('person')
            <x-ui.forms.select :label="$label" :name="$path" :mark="$mark" :searchable="true" :options="[['value' => '', 'label' => '—'], ...FormPresenter::people($this->people, data_get($this->form->answers, $spot))]"
                               :attributes="FormPresenter::model($path, $referenced)"/>
            @break

        @case('date')
            <x-ui.forms.date :label="$label" :prefix="$path . '.'" :name="$path" :mark="$mark" :spaced="false" :start-year="FormPresenter::lastYear()" :end-year="1300"/>
            @break

        @case('file')
            @php($saved = $files[$spot] ?? [])
            <div class="flex flex-col gap-2">
                @if(count($saved) < StoreFormFileAction::MAX_PER_FIELD)
                    <div wire:key="form-attach-{{ $spot }}" class="contents">
                        <x-ui.forms.attach id="{{ $path }}" :heading="$label" :mark="$mark" wire:model="form.uploads.{{ $spot }}" :append="false"
                                           :accept="StoreFormFileAction::MIMES" mimes="PDF، تصویر، Word، Excel، متن"
                                           :max-kb="config('uploads.image')" :max-files="StoreFormFileAction::MAX_PER_FIELD"
                                           :error="[...$errors->get($path), ...$errors->get('form.uploads.' . $spot), ...Arr::flatten($errors->get('form.uploads.' . $spot . '.*'))]"/>
                    </div>
                @else
                    <p wire:key="form-attach-full-{{ $spot }}" id="{{ $path }}" class="px-1 text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $label }}</p>
                @endif
                @include('livewire.dashboard.form.files', ['items' => $saved, 'removable' => true, 'group' => $spot])
            </div>
            @break

        @case('rows')
            @include('livewire.dashboard.form.rows')
            @break

        @case('calculated')
            <x-ui.forms.input :label="$label" :name="'calc.' . $spot" :disabled="true" value="{{ $calculated[$spot] ?? '' }}"/>
            @break

        @case('prefilled')
            @break

        @case('time')
            <x-ui.forms.input type="time" :label="$label" :name="$path" :mark="$mark" wire:model="{{ $path }}" dir="ltr"/>
            @break

        @case('integer')
        @case('decimal')
        @case('slider')
        @case('duration')
            <x-ui.forms.input :label="$label" :name="$path" :mark="$mark" :hint="$hint" wire:model="{{ $path }}" inputmode="decimal" dir="ltr"/>
            @break

        @default
            <x-ui.forms.input :type="['email' => 'email', 'url' => 'url', 'phone' => 'tel'][$type] ?? 'text'" :label="$label" :name="$path" :mark="$mark"
                              wire:model="{{ $path }}" dir="{{ $type === 'short_text' ? 'auto' : 'ltr' }}"/>
    @endswitch

    @if(isset($hints[$spot]))
        <p wire:key="form-previous-{{ $spot }}" class="mt-1.5 px-1 text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ $hints[$spot] }}</p>
    @endif

    @if(!empty($field['help']))
        <p wire:key="form-help-{{ $spot }}" class="mt-1.5 px-1 text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ $field['help'] }}</p>
    @endif
    </div>
</div>

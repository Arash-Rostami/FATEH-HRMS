<?php

namespace App\Livewire\Dashboard\Tab\Forms;

use App\Enums\AppreciationSticker;
use Illuminate\Validation\Rule;
use Livewire\Form;

class AppreciationForm extends Form
{
    public string $sticker = '';

    protected function rules(): array
    {
        return [
            'sticker' => ['required', Rule::enum(AppreciationSticker::class)->only(AppreciationSticker::cards())],
        ];
    }

    protected function messages(): array
    {
        return [
            'sticker.required' => 'یک استیکر انتخاب کنید.',
            'sticker.enum' => 'یک استیکر از فهرست انتخاب کنید.',
        ];
    }
}

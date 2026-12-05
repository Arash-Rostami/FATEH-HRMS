<?php

namespace App\Livewire\Dashboard\Tab\Forms;

use App\Enums\AppreciationSticker;
use Illuminate\Validation\Rule;
use Livewire\Form;

class AppreciationForm extends Form
{
    public const MAX_MESSAGE_LENGTH = 1000;

    public string $message = '';
    public string $sticker = '';

    protected function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.self::MAX_MESSAGE_LENGTH],
            'sticker' => ['required', Rule::enum(AppreciationSticker::class)],
        ];
    }

    protected function messages(): array
    {
        return [
            'message.required' => 'متن قدردانی را بنویسید.',
            'message.max' => 'متن قدردانی باید حداکثر :max نویسه باشد.',
            'sticker.required' => 'یک استیکر انتخاب کنید.',
            'sticker.enum' => 'یک استیکر از فهرست انتخاب کنید.',
        ];
    }
}

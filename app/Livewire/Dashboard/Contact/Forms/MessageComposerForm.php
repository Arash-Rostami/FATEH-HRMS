<?php

namespace App\Livewire\Dashboard\Contact\Forms;

use App\Services\Messaging\AttachmentScreening;
use Livewire\Form;
use Livewire\Attributes\Validate;

class MessageComposerForm extends Form
{
    #[Validate('required_without:attachments|string|max:2000', onUpdate: false)]
    public string $body = '';

    public array $attachments = [];

    #[Validate('nullable|exists:messages,id', onUpdate: false)]
    public ?int $replyToId = null;

    protected function rules(): array
    {
        return [
            'attachments' => 'nullable|array|max:' . config('uploads.max_files.form'),
            'attachments.*' => 'file|max:' . config('uploads.document') . '|mimes:' . implode(',', AttachmentScreening::rules()['accept']),
        ];
    }

    protected function messages(): array
    {
        return [
            'body.required_without' => 'متن پیام را بنویسید یا یک فایل پیوست کنید.',
            'body.max' => 'متن پیام نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
            'attachments.max' => 'حداکثر ' . convertToPersian((string) config('uploads.max_files.form')) . ' فایل می‌توانید ضمیمه کنید.',
            'attachments.*.file' => 'این فایل باز نشد. دوباره آن را انتخاب کنید.',
            'attachments.*.max' => AttachmentScreening::rules()['msg']['size'],
            'attachments.*.mimes' => AttachmentScreening::rules()['msg']['type'],
            'replyToId.exists' => 'پیام اصلی در دسترس نیست. کادر پاسخ را ببندید و متن را به‌صورت پیام تازه بفرستید.',
        ];
    }
}

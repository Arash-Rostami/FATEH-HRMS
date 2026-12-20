<?php

namespace App\Livewire\Dashboard\Ths\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class ReplyForm extends Form
{
    #[Validate('required_without:files|string|max:4000')]
    public string $body = '';

    public array $files = [];

    protected function rules(): array
    {
        return [
            'files' => 'nullable|array|max:' . config('uploads.max_files.reply'),
            'files.*' => 'file|max:' . config('uploads.document') . '|mimes:' . uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text'),
        ];
    }

    public function validationAttributes(): array
    {
        return ['body' => 'متن پاسخ', 'files' => 'پیوست‌ها', 'files.*' => 'فایل پیوست'];
    }

    protected function messages(): array
    {
        return [
            'body.required_without' => 'پاسخی بنویسید یا دست‌کم یک فایل پیوست کنید.',
            'body.max' => 'متن پاسخ نباید بیشتر از ۴۰۰۰ کاراکتر باشد.',
            'files.max' => 'می‌توانید حداکثر ' . convertToPersian(config('uploads.max_files.reply')) . ' فایل پیوست کنید.',
            'files.*.file' => 'فایل پیوست خوانده نشد. دوباره آن را انتخاب کنید.',
            'files.*.max' => 'حجم فایل نباید بیشتر از ' . convertToPersian((string) intdiv((int) config('uploads.document'), 1024)) . ' مگابایت باشد.',
            'files.*.mimes' => 'این نوع فایل پذیرفته نمی‌شود. تصویر، PDF، سند Word یا ODT، فایل Excel یا ODS، و فایل Markdown (md) یا متنی (txt) مجاز است.',
        ];
    }
}

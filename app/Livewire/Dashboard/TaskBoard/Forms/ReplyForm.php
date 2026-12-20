<?php

namespace App\Livewire\Dashboard\TaskBoard\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class ReplyForm extends Form
{
    #[Validate('required_without:files|string|max:4000', onUpdate: false)]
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
        return ['body' => 'متن پیام', 'files' => 'پیوست‌ها', 'files.*' => 'فایل پیوست'];
    }

    protected function messages(): array
    {
        return [
            'body.required_without' => 'یک پیام بنویسید یا فایل پیوست کنید.',
            'body.max' => 'متن پاسخ نباید بیشتر از ۴۰۰۰ کاراکتر باشد.',
            'files.max' => 'حداکثر ' . convertToPersian((string) config('uploads.max_files.reply')) . ' فایل می‌توانید ضمیمه کنید.',
            'files.*.file' => 'فایل ضمیمه باید معتبر باشد.',
            'files.*.max' => 'حجم فایل نباید بیشتر از ' . convertToPersian((string) intdiv((int) config('uploads.document'), 1024)) . ' مگابایت باشد.',
            'files.*.mimes' => 'این نوع فایل پذیرفته نمی‌شود. از تصویر، PDF، Word یا ODT، Excel یا ODS، Markdown (md) یا txt استفاده کنید.',
        ];
    }
}

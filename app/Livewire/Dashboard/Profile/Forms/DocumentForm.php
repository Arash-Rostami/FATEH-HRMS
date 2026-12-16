<?php

namespace App\Livewire\Dashboard\Profile\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class DocumentForm extends Form
{
    public array $files = [];

    #[Validate('nullable|string|max:100')]
    public string $customType = '';

    public mixed $customFile = null;

    public function rulesForStandardUpload(string $key): array
    {
        return [
            "files.{$key}" => 'required|file|mimes:' . uploadMimes('pdf', 'photo', 'webp') . '|max:' . config('uploads.document'),
        ];
    }

    public function rulesForCustomUpload(): array
    {
        return [
            'customType' => 'required|string|max:100',
            'customFile' => 'required|file|mimes:' . uploadMimes('pdf', 'photo', 'webp') . '|max:' . config('uploads.document'),
        ];
    }

    public function messagesForStandardUpload(string $key): array
    {
        return [
            "files.{$key}.required" => 'لطفاً یک فایل انتخاب کنید.',
            "files.{$key}.file"     => 'یک فایل معتبر بارگذاری کنید.',
            "files.{$key}.mimes"    => $this->mimesMessage(),
            "files.{$key}.max"      => $this->maxMessage(),
        ];
    }

    private function mimesMessage(): string
    {
        $types = collect(explode(',', uploadMimes('pdf', 'photo', 'webp')))->map(fn (string $e): string => strtoupper($e));

        return 'فرمت فایل باید ' . $types->slice(0, -1)->implode('، ') . ' یا ' . $types->last() . ' باشد.';
    }

    private function maxMessage(): string
    {
        return 'حجم فایل نباید بیشتر از ' . convertToPersian((string) round(config('uploads.document') / 1024, 1)) . ' مگابایت باشد.';
    }

    public function messagesForCustomUpload(): array
    {
        return [
            'customType.required' => 'برای مدرک عنوان بنویسید.',
            'customType.max'      => 'عنوان مدرک را در حداکثر ۱۰۰ کاراکتر بنویسید.',
            'customFile.required' => 'فایل مدرک را انتخاب کنید.',
            'customFile.mimes'    => $this->mimesMessage(),
            'customFile.max'      => $this->maxMessage(),
        ];
    }

    public function validateStandardUpload(string $key): void
    {
        $this->validate($this->rulesForStandardUpload($key), $this->messagesForStandardUpload($key));
    }

    public function validateCustomUpload(): void
    {
        $this->validate($this->rulesForCustomUpload(), $this->messagesForCustomUpload());
    }
}

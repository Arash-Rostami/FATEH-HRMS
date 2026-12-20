<?php

namespace App\Livewire\Dashboard\Suggestion\Forms;

use App\Models\Department;
use App\Models\Suggestion;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Form;

class SuggestionForm extends Form
{
    #[Validate('required|string|min:3|max:255')]
    public string $title = '';

    #[Validate('required|string|min:10|max:10000')]
    public string $descriptionSelf = '';

    #[Validate('array|max:50')]
    public array $departments = [];

    #[Validate('required|array|min:1')]
    public array $rule = [];

    #[Validate('required|array|min:1')]
    public array $purpose = [];

    #[Validate('required|in:low,medium,high')]
    public string $priority = 'medium';

    public $attachment = null;

    public bool $selfFill = false;
    public string $feedbackTeam = '';
    public string $descriptionTeam = '';
    public array $feedback = [];
    public array $descriptionDepts = [];

    public function validated(): array
    {
        return $this->validate();
    }

    protected function rules(): array
    {
        return [
            'attachment' => 'nullable|file|mimes:' . uploadMimes('pdf', 'photo', 'webp', 'text') . '|max:' . config('uploads.document'),
            'departments.*' => ['string', 'distinct', Rule::in(Department::getCachedModels()->keys()->all())],
            'purpose.*' => ['string', 'distinct', Rule::in(array_keys(Suggestion::PURPOSES))],
            'rule.*' => ['string', 'distinct', Rule::in(array_keys(Suggestion::RULES))],
            'selfFill' => ['boolean'],
            'feedbackTeam' => ['nullable', 'string', 'in:agree,neutral,disagree'],
            'descriptionTeam' => ['nullable', 'string', 'max:2000'],
            'feedback' => ['array'],
            'feedback.*' => ['string', 'in:agree,neutral,disagree'],
            'descriptionDepts' => ['array'],
            'descriptionDepts.*' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'title' => 'عنوان پیشنهاد',
            'descriptionSelf' => 'شرح پیشنهاد',
            'departments' => 'واحدهای مرتبط',
            'purpose' => 'هدف',
            'rule' => 'اصول سازمان',
            'priority' => 'اولویت',
            'attachment' => 'پیوست',
            'feedbackTeam' => 'نظر واحد شما',
            'feedback.*' => 'نظر واحد مرتبط',
            'descriptionTeam' => 'توضیح نظر واحد شما',
            'descriptionDepts.*' => 'توضیح نظر واحد مرتبط',
            'departments.*' => 'واحد مرتبط',
            'purpose.*' => 'هدف',
            'rule.*' => 'اصل سازمان',
            'selfFill' => 'ثبت نظر واحدها توسط من',
        ];
    }

    protected function messages(): array
    {
        return [
            'title.required' => 'برای پیشنهاد یک عنوان کوتاه بنویسید.',
            'title.string' => 'عنوان باید متن باشد.',
            'title.min' => 'عنوان باید حداقل ۳ کاراکتر باشد.',
            'title.max' => 'عنوان نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            'descriptionSelf.required' => 'شرح پیشنهاد را بنویسید.',
            'descriptionSelf.string' => 'توضیحات باید متن باشد.',
            'descriptionSelf.min' => 'توضیحات باید حداقل ۱۰ کاراکتر باشد.',
            'descriptionSelf.max' => 'شرح پیشنهاد نباید بیشتر از ۱۰٬۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
            'departments.array' => 'واحدهای مرتبط را از فهرست انتخاب کنید.',
            'departments.max' => 'حداکثر ۵۰ واحد را می‌توانید انتخاب کنید.',
            'departments.*.string' => 'واحدهای مرتبط را از فهرست انتخاب کنید.',
            'departments.*.distinct' => 'یک واحد را بیش از یک بار انتخاب کرده‌اید. تکراری را بردارید.',
            'departments.*.in' => 'واحد انتخابی معتبر نیست. واحد را از فهرست انتخاب کنید.',
            'purpose.*.string' => 'هدف را از گزینه‌های فرم انتخاب کنید.',
            'purpose.*.distinct' => 'یک هدف را بیش از یک بار انتخاب کرده‌اید. تکراری را بردارید.',
            'purpose.*.in' => 'هدف انتخابی معتبر نیست. هدف را از گزینه‌های فرم انتخاب کنید.',
            'rule.*.string' => 'اصول سازمان را از گزینه‌های فرم انتخاب کنید.',
            'rule.*.distinct' => 'یک اصل را بیش از یک بار انتخاب کرده‌اید. تکراری را بردارید.',
            'rule.*.in' => 'اصل انتخابی معتبر نیست. اصل را از گزینه‌های فرم انتخاب کنید.',
            'selfFill.boolean' => 'گزینهٔ ثبت نظر واحدها را روشن یا خاموش کنید.',
            'feedbackTeam.string' => 'نظر واحد خود را از گزینه‌های فرم انتخاب کنید.',
            'descriptionTeam.string' => 'توضیح نظر واحد باید متن باشد.',
            'descriptionTeam.max' => 'توضیح نظر واحد شما نباید بیشتر از ۲۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
            'feedback.array' => 'نظر واحدهای مرتبط را از گزینه‌های فرم انتخاب کنید.',
            'feedback.*.string' => 'نظر هر واحد را از گزینه‌های فرم انتخاب کنید.',
            'descriptionDepts.array' => 'توضیح نظر واحدها معتبر نیست. صفحه را تازه کنید.',
            'descriptionDepts.*.string' => 'توضیح نظر هر واحد باید متن باشد.',
            'descriptionDepts.*.max' => 'توضیح نظر هر واحد نباید بیشتر از ۲۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
            'purpose.required' => 'دست‌کم یک هدف انتخاب کنید.',
            'purpose.array' => 'هدف را از گزینه‌های فرم انتخاب کنید.',
            'purpose.min' => 'حداقل یک هدف باید انتخاب شود.',
            'rule.required' => 'دست‌کم یکی از اصول سازمان را انتخاب کنید.',
            'rule.array' => 'اصول سازمان را از گزینه‌های فرم انتخاب کنید.',
            'rule.min' => 'دست‌کم یکی از اصول سازمان را انتخاب کنید.',
            'priority.required' => 'انتخاب اولویت الزامی است.',
            'priority.in' => 'اولویت انتخابی معتبر نیست.',
            'attachment.file' => 'فایل انتخاب شده معتبر نیست.',
            'attachment.mimes' => 'فقط PDF، تصویر PNG، JPG، JPEG و WEBP، یا فایل Markdown (md) انتخاب کنید.',
            'attachment.max' => 'حجم فایل باید حداکثر ' . convertToPersian((string) (config('uploads.document') / 1024)) . ' مگابایت باشد.',
            'feedbackTeam.in' => 'نظر واحد خود را از گزینه‌های فرم انتخاب کنید.',
            'feedback.*.in' => 'نظر هر واحد را از گزینه‌های فرم انتخاب کنید.',
        ];
    }
}

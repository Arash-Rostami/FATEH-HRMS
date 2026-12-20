<?php

namespace App\Livewire\Dashboard\Ths\Forms;

use App\Models\Department;
use App\Models\Ticket;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Form;

class TicketForm extends Form
{
    public string $targetDepartment = '';

    public array $requestTypeOptions = [];

    public string $requestType = 'support';

    public string $requestArea = '';

    #[Validate('required|in:low,medium,high')]
    public string $priority = 'low';

    #[Validate('required|string|max:255')]
    public string $subject = '';

    #[Validate('required|string|max:5000')]
    public string $description = '';


    public array $files = [];

    public static function optionRules(string $targetDepartment, string $requestType): array
    {
        $dept = in_array($targetDepartment, ['', 'N/A'], true) ? null : $targetDepartment;
        $areas = array_keys(array_filter(Ticket::getCustomRequestAreaOptions($dept, $requestType), fn($label, $key) => $key !== '', ARRAY_FILTER_USE_BOTH));

        return [
            'targetDepartment' => ['nullable', 'string', Rule::in([...Department::getOfferedTicketOptions()->keys(), 'N/A', ''])],
            'requestType' => ['required', 'string', Rule::in(array_keys(Ticket::getCustomRequestTypeOptions($dept)))],
            'requestArea' => ['required', 'string', Rule::in($areas)],
        ];
    }

    protected function rules(): array
    {
        return [
            ...static::optionRules($this->targetDepartment, $this->requestType),
            'files' => 'nullable|array|max:' . config('uploads.max_files.reply'),
            'files.*' => 'file|max:' . config('uploads.document') . '|mimes:' . uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'opendoc', 'text'),
        ];
    }

    protected function messages(): array
    {
        return [
            'requestType.required' => 'نوع درخواست را انتخاب کنید.',
            'requestArea.required' => 'حوزهٔ درخواست را انتخاب کنید.',
            'requestType.in' => 'نوع درخواست را از فهرست انتخاب کنید.',
            'requestArea.in' => 'حوزهٔ درخواست را از گزینه‌های همین نوع درخواست انتخاب کنید.',
            'targetDepartment.in' => 'یک واحد رسیدگی‌کننده از فهرست انتخاب کنید.',
            'priority.required' => 'اولویت را انتخاب کنید.',
            'priority.in' => 'اولویت انتخاب‌شده نامعتبر است.',
            'subject.required' => 'موضوع تیکت را وارد کنید.',
            'subject.max' => 'موضوع را در حداکثر ۲۵۵ کاراکتر بنویسید.',
            'description.required' => 'شرح درخواست را بنویسید.',
            'description.max' => 'شرح درخواست را در حداکثر ۵۰۰۰ کاراکتر بنویسید.',
            'files.max' => 'می‌توانید حداکثر ' . convertToPersian(config('uploads.max_files.reply')) . ' فایل پیوست کنید.',
            'files.*.file' => 'فایل پیوست خوانده نشد. دوباره آن را انتخاب کنید.',
            'files.*.max' => 'حجم فایل نباید بیشتر از ' . convertToPersian((string) intdiv((int) config('uploads.document'), 1024)) . ' مگابایت باشد.',
            'files.*.mimes' => 'این نوع فایل پذیرفته نمی‌شود. تصویر، PDF، سند Word یا ODT، فایل Excel یا ODS، و فایل Markdown (md) یا متنی (txt) مجاز است.',
        ];
    }


    public function validationAttributes(): array
    {
        return [
            'targetDepartment' => 'واحد رسیدگی‌کننده',
            'requestType' => 'نوع درخواست',
            'requestArea' => 'حوزهٔ درخواست',
            'priority' => 'اولویت',
            'subject' => 'موضوع تیکت',
            'description' => 'شرح درخواست',
            'files' => 'پیوست‌ها',
            'files.*' => 'فایل پیوست',
        ];
    }
}

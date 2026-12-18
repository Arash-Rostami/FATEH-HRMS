<?php

namespace App\Livewire\Dashboard\Suggestion\Forms;

use App\Enums\SuggestionStage;
use App\Models\Department;
use Illuminate\Validation\Rule;
use Livewire\Form;

class DecisionForm extends Form
{
    public string $decision = '';
    public string $decisionComment = '';
    public string $referralActions = '';
    public array $referralDepts = [];

    public const DECISIONS = [
        SuggestionStage::Accepted->value => 'پذیرش',
        SuggestionStage::Rejected->value => 'رد',
        SuggestionStage::UnderReview->value => 'نیاز به تکمیل',
    ];

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(array_keys(self::DECISIONS))],
            'decisionComment' => ['nullable', 'required_if:decision,rejected,under_review', 'string', 'max:2000'],
            'referralDepts' => ['array', 'max:50'],
            'referralDepts.*' => ['string', 'distinct', Rule::in(Department::getCachedModels()->keys()->diff(['MA'])->all())],
            'referralActions' => [
                'nullable',
                Rule::requiredIf(fn () => $this->decision === 'accepted' && $this->referralDepts !== []),
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'پذیرش، رد یا نیاز به تکمیل را انتخاب کنید.',
            'decision.string' => 'تصمیم را از گزینه‌های فرم انتخاب کنید.',
            'decision.in' => 'تصمیم را از گزینه‌های فرم انتخاب کنید.',
            'decisionComment.required_if' => 'برای رد یا نیاز به تکمیل، دلیل را در توضیح تصمیم بنویسید.',
            'decisionComment.string' => 'توضیح تصمیم باید متن باشد.',
            'decisionComment.max' => 'توضیح تصمیم نباید بیشتر از ۲۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
            'referralDepts.array' => 'واحدهای مسئول اجرا را از فهرست انتخاب کنید.',
            'referralDepts.max' => 'حداکثر ۵۰ واحد را می‌توانید انتخاب کنید.',
            'referralDepts.*.string' => 'واحدهای مسئول اجرا را از فهرست انتخاب کنید.',
            'referralDepts.*.distinct' => 'یک واحد را بیش از یک بار انتخاب کرده‌اید. تکراری را بردارید.',
            'referralDepts.*.in' => 'یک یا چند واحد انتخابی معتبر نیست. واحد را از فهرست انتخاب کنید.',
            'referralActions.required' => 'برای ارجاع به واحدها، کارهای لازم برای اجرا را بنویسید.',
            'referralActions.string' => 'کارهای لازم برای اجرا باید متن باشد.',
            'referralActions.max' => 'کارهای لازم برای اجرا نباید بیشتر از ۲۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
        ];
    }

    public function validated(): array
    {
        return $this->validate();
    }

    public function validationAttributes(): array
    {
        return [
            'decision' => 'تصمیم',
            'decisionComment' => 'توضیح تصمیم',
            'referralDepts' => 'واحدهای مسئول اجرا',
            'referralDepts.*' => 'واحد مسئول اجرا',
            'referralActions' => 'کارهای لازم برای اجرا',
        ];
    }
}

<?php

namespace App\Livewire\Dashboard\Suggestion\Forms;

use Livewire\Form;

class FeedbackForm extends Form
{
    public string $feedback = '';
    public string $comment = '';

    public function rules(): array
    {
        return [
            'feedback' => ['required', 'string', 'in:agree,neutral,disagree'],
            'comment' => ['nullable', 'required_if:feedback,disagree', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'feedback.required' => 'نظر واحدتان را انتخاب کنید.',
            'feedback.string' => 'نظر واحدتان را از گزینه‌های فرم انتخاب کنید.',
            'feedback.in' => 'نظر واحدتان را از گزینه‌های فرم انتخاب کنید.',
            'comment.required_if' => 'برای مخالفت، دلیل را در توضیح بنویسید.',
            'comment.string' => 'توضیح نظر باید متن باشد.',
            'comment.max' => 'توضیح نظر نباید بیشتر از ۲۰۰۰ کاراکتر باشد. متن را کوتاه‌تر کنید.',
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'feedback' => 'نظر واحد',
            'comment' => 'توضیح نظر',
        ];
    }

    public function validated(): array
    {
        return $this->validate();
    }
}

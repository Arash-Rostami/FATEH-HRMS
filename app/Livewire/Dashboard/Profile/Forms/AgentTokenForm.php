<?php

namespace App\Livewire\Dashboard\Profile\Forms;

use App\Livewire\Dashboard\Profile\Actions\CreateAgentTokenAction;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\McpService;
use Illuminate\Validation\Rule;
use Livewire\Form;

class AgentTokenForm extends Form
{
    public string $name = '';

    public array $abilities = [];

    public int $days = 30;

    public function defaults(): void
    {
        $this->reset();
        $this->abilities = array_values(array_filter(McpService::abilities(), fn (string $ability): bool => $ability === McpService::abilityFor(McpService::moduleOf($ability), AgentTool::READ)));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(McpService::abilities())],
            'days' => ['required', 'integer', Rule::in(CreateAgentTokenAction::DAYS)],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'یک نام برای کلید بنویسید.',
            'name.max' => 'نام کلید را به حداکثر ۶۰ کاراکتر کوتاه کنید.',
            'abilities.required' => CreateAgentTokenAction::ABILITIES_REQUIRED,
            'abilities.min' => CreateAgentTokenAction::ABILITIES_REQUIRED,
            'abilities.*.in' => 'بخش‌های مجاز و سطح دسترسی را دوباره انتخاب کنید.',
            'days.required' => 'مدت اعتبار را انتخاب کنید.',
            'days.in' => CreateAgentTokenAction::DAYS_INVALID,
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'نام کلید',
            'abilities' => 'سطح دسترسی',
            'days' => 'مدت اعتبار',
        ];
    }
}

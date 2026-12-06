<?php

namespace App\View\Composers;

use App\Services\Mcp\Contracts\AgentModule;
use App\Services\McpService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AiAssistantComposer
{
    public function compose(View $view): void
    {
        $view->with([
            'aiAccess' => config('app.ai_assistant_access'),
            'aiAssistantBaseSrc' => aiAssistantOn() ? $this->baseSrc() : null,
            'aiViews' => [
                'ths' => thsAiOn(),
                'channel' => channelAiOn(),
                'correspondence' => correspondenceAiOn(),
                'contact' => contactAiOn(),
            ],
            'agentModules' => $this->agentModules(),
        ]);
    }

    private function agentModules(): array
    {
        if (tenantOff('mcp')) {
            return [];
        }

        return array_map(fn (AgentModule $module): string => $module->key(), McpService::modules());
    }

    private function baseSrc(): string
    {
        $user = auth()->user();

        return rtrim(config('services.ai_assistant.url'), '/')
            . '/?user=' . Str::slug(config('app.name_en')) . '_' . $user->getAuthIdentifier()
            . '&lang=' . config('app.ai_assistant_lang')
            . '&role=' . ($user->hasElevatedRole() ? 'admin' : 'user');
    }
}

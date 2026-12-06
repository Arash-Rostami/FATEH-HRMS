<?php

namespace App\Livewire\Dashboard\Profile;

use App\Livewire\Dashboard\Profile\Actions\CreateAgentTokenAction;
use App\Livewire\Dashboard\Profile\Actions\RevokeAgentTokenAction;
use App\Livewire\Dashboard\Profile\Forms\AgentTokenForm;
use App\Livewire\Dashboard\Profile\Presentation\AgentTokenPresenter;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\McpService;
use App\Traits\Livewire\AnnouncesInvalidForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class Agent extends Component
{
    use AnnouncesInvalidForm;

    public AgentTokenForm $agentForm;

    protected ?string $newToken = null;

    private ?AgentTokenPresenter $presenter = null;

    protected function announceInvalidOn(): array
    {
        return ['createAgentToken'];
    }

    public function boot(): void
    {
        abort_if(tenantOff('mcp'), 404);
    }

    public function mount(): void
    {
        $this->resetAgentForm();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.profile.agent.placeholder');
    }

    public function createAgentToken(CreateAgentTokenAction $action): void
    {
        $this->agentForm->validate();

        $this->newToken = $action->execute(
            Auth::user(),
            $this->agentForm->name,
            $this->agentForm->abilities,
            $this->agentForm->days,
        );

        $this->resetAgentForm();

        $this->dispatch('toast', message: 'کلید ساخته شد. همین حالا آن را کپی کنید.', type: 'success');
    }

    public function revokeAgentToken(RevokeAgentTokenAction $action, int $tokenId): void
    {
        if ($action->execute(Auth::user(), $tokenId)) {
            $this->dispatch('toast', message: 'کلید لغو شد.', type: 'success');
        }
    }

    public function revokeAllAgentTokens(RevokeAgentTokenAction $action): void
    {
        $action->all(Auth::user());

        $this->dispatch('toast', message: 'همهٔ کلیدها لغو شدند.', type: 'success');
    }

    #[Renderless]
    public function applyAgentPreset(string $preset, ?array $modules = null): void
    {
        if (! in_array($preset, [AgentTool::READ, AgentTool::WRITE], true)) {
            return;
        }

        $offered = $this->visible(McpService::abilities());
        $verbs = $preset === AgentTool::WRITE ? [AgentTool::READ, AgentTool::WRITE] : [AgentTool::READ];

        $wanted = [];

        foreach (array_unique(array_map(McpService::moduleOf(...), $offered)) as $module) {
            if ($modules !== null && ! in_array($module, $modules, true)) {
                continue;
            }

            if ($preset === AgentTool::READ || in_array(McpService::abilityFor($module, AgentTool::WRITE), $offered, true)) {
                array_push($wanted, ...array_map(fn (string $verb): string => McpService::abilityFor($module, $verb), $verbs));
            }
        }

        $this->agentForm->abilities = array_values(array_filter(
            $offered,
            fn (string $ability): bool => in_array($ability, $wanted, true),
        ));
    }

    public function dismissAgentToken(): void {}

    public function render(): View
    {
        $presenter = $this->presenter();
        $rows = $presenter->rows(Auth::user());
        $tokens = collect($rows);
        $modules = collect($presenter->moduleOptions());

        return view('livewire.dashboard.profile.agent', [
            'newToken' => $this->newToken,
            'agentTokens' => $rows,
            'agentCapacity' => $presenter->capacity($rows),
            'agentPolling' => $this->newToken === null && $tokens->contains('waiting', true),
            'agentAbilities' => $presenter->abilityOptions(),
            'agentModules' => $modules->all(),
            'agentCanWrite' => $modules->contains('writable', true),
            'agentEmailTrusted' => Auth::user()->hasTrustedEmail(),
            'agentReadSummary' => $presenter->readSummary(),
            'agentWriteSummary' => $presenter->writeSummary(),
            'agentConnection' => $presenter->connection(),
            'agentSecretRows' => $this->newToken
                ? collect($presenter->connection($this->newToken))->where('secret', true)->values()->all()
                : [],
            'agentGuide' => $presenter->guide(),
            'agentPrompts' => $presenter->prompts(),
        ]);
    }

    private function resetAgentForm(): void
    {
        $this->agentForm->defaults();
        $this->agentForm->abilities = $this->visible($this->agentForm->abilities);
    }

    private function visible(array $abilities): array
    {
        $modules = $this->presenter()->moduleKeys();

        return array_values(array_filter(
            $abilities,
            fn (string $ability) => in_array(McpService::moduleOf($ability), $modules, true),
        ));
    }

    private function presenter(): AgentTokenPresenter
    {
        return $this->presenter ??= new AgentTokenPresenter;
    }
}

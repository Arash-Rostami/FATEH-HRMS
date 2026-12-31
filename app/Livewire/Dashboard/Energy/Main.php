<?php

namespace App\Livewire\Dashboard\Energy;

use App\Livewire\Dashboard\Energy\Actions\SubmitTestAction;
use App\Livewire\Dashboard\Energy\Presentation\EnergyPresenter;
use App\Models\EnergyTest as EnergyModel;
use App\Services\EnergyQuestionService;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    public int $step = 1;
    public int $totalSteps = 0;
    #[Locked]
    public ?bool $back = null;
    #[Locked]
    public int $monthIndex = 0;
    public bool $canProceed = false;
    public bool $canSubmit = false;
    public bool $showSurvey = true;
    public float $progress = 0;
    #[Locked]
    public array $questions = [];
    #[Locked]
    public array $prompts = [];
    #[Locked]
    public array $sections = [];
    public array $answers = [];

    #[\Livewire\Attributes\Session]
    #[Url(as: 'tab')]
    public string $activeTab = 'survey';

    public function mount(): void
    {
        if (!in_array($this->activeTab, ['survey', 'chart'], true)) {
            $this->activeTab = 'survey';
        }

        $this->showSurvey = EnergyModel::canSubmit(auth()->id());

        if (!$this->showSurvey) return;

        $this->fill(app(EnergyQuestionService::class)->getQuestions());

        $this->totalSteps = count($this->questions);
        $this->answers = array_map(fn($qs) => array_fill(0, count($qs), false), $this->questions);

        $this->updateState();
    }

    public function nextStep(): void
    {
        if ($this->step < $this->totalSteps) {
            $this->step++;
            $this->back = false;
            $this->updateState();
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
            $this->back = true;
            $this->updateState();
        }
    }

    public function submitTest(SubmitTestAction $action): void
    {
        if (!$this->showSurvey) {
            return;
        }

        try {
            $bank = app(EnergyQuestionService::class)->getQuestions();

            if ($bank['monthIndex'] !== $this->monthIndex) {
                throw new InvalidArgumentException('دورهٔ پرسشنامه تغییر کرده است؛ صفحه را دوباره باز کنید');
            }

            $action->execute($this->answers, $bank['questions'], $bank['monthIndex']);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            return;
        }

        $this->showSurvey = false;
        $this->dispatch('toast', message: 'پاسخ با موفقیت ذخیره شد.', type: 'success');
        $this->dispatch('energy-test-submitted')->to('dashboard.energy.chart');
    }

    public function switchTab(string $tabId): void
    {
        if (in_array($tabId, ['survey', 'chart'], true)) {
            $this->activeTab = $tabId;
        }
    }

    public function updatedAnswers(mixed $value, string $name): void
    {
        if (!$value) {
            $this->updateState();
            return;
        }

        $parts = explode('.', $name, 2);

        if (count($parts) < 2) {
            $this->updateState();
            return;
        }

        [$category, $index] = $parts;
        if (!array_key_exists($index, $this->questions[$category] ?? [])) {
            $this->updateState();
            return;
        }

        $index = (int) $index;
        $count = count($this->questions[$category]);

        $uncheckIndices = $index === $count - 1 ? range(0, $count - 2) : [$count - 1];
        foreach ($uncheckIndices as $i) {
            $this->answers[$category][$i] = false;
        }

        $this->updateState();
    }

    #[Computed]
    protected function testStats(): EnergyModel
    {
        return EnergyModel::where('user_id', auth()->id())
            ->selectRaw('COUNT(*) as total, MAX(completed_at) as completed_at')
            ->first();
    }

    #[Computed]
    public function userTestCount(): int
    {
        return (int) $this->testStats->total;
    }

    #[Computed]
    public function cooldownDays(): ?int
    {
        if ($this->showSurvey) {
            return null;
        }

        $last = $this->testStats->completed_at;

        if (!$last) {
            return null;
        }

        $remaining = now()->diffInHours($last->copy()->addDays(25));

        return max(0, (int) ceil($remaining / 24));
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.energy.placeholder');
    }

    public function render(): View
    {
        return view('livewire.dashboard.energy', [
            'categoryKeys' => array_keys($this->questions),
            'presenter' => new EnergyPresenter(),
        ]);
    }

    private function updateState(): void
    {
        $keys = array_keys($this->questions);

        if (empty($keys) || $this->step < 1 || $this->step > count($keys)) {
            $this->canProceed = false;
            $this->canSubmit = false;
            $this->progress = 0;
            return;
        }

        $currentCategory = $keys[$this->step - 1];

        $this->canProceed = in_array(true, $this->answers[$currentCategory] ?? [], strict: true);

        $this->canSubmit = $this->step === $this->totalSteps
            && collect($this->questions)->every(fn($qs, $cat) => in_array(true, $this->answers[$cat] ?? [], strict: true));

        $this->progress = (($this->step - 1) / $this->totalSteps) * 100;
    }
}

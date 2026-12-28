<?php

namespace App\Livewire\Dashboard\Energy;

use App\Livewire\Dashboard\Energy\Presentation\ChartPresenter;
use App\Models\EnergyTest;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\EnergyQuestionService;
use App\Services\PersolTeamService as TeamData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Defer;
use Livewire\Attributes\On;
use Livewire\Component;

#[Defer]
class Chart extends Component
{
    #[Computed]
    public function companyAverages(): array
    {
        $userId = $this->user->id;
        $cutoff = now()->subMonths(18);

        return ModelCacheVersion::remember(
            EnergyTest::class,
            "company_averages:{$userId}",
            now()->addMinutes(15),
            fn () => EnergyTest::query()
                ->whereIn('energy_tests.user_id', User::visibleOnBoard()->select('users.id'))
                ->where('energy_tests.user_id', '!=', $userId)
                ->where(fn($q) => $q->where('energy_tests.completed_at', '>=', $cutoff)->orWhere('energy_tests.created_at', '>=', $cutoff))
                ->selectRaw('
                    COALESCE(AVG(mind_score), 0) as mind,
                    COALESCE(AVG(emotion_score), 0) as emotion,
                    COALESCE(AVG(physique_score), 0) as physique,
                    COALESCE(AVG(soul_score), 0) as soul,
                    COALESCE(AVG(overall_score), 0) as overall
                ')
                ->first()
                ->toArray()
        );
    }

    #[Computed]
    public function history(): array
    {
        $cutoff = now()->subMonths(18);

        return EnergyTest::query()
            ->where('user_id', $this->user->id)
            ->where(fn($q) => $q->where('completed_at', '>=', $cutoff)->orWhere('created_at', '>=', $cutoff))
            ->orderBy('completed_at')
            ->selectRaw("
                completed_at as date,
                mind_score as mind,
                emotion_score as emotion,
                physique_score as physique,
                soul_score as soul,
                overall_score as overall
            ")
            ->get()
            ->map(fn($row) => array_merge($row->toArray(), ['date' => toJalali($row->date, 'Y/m/d')]))
            ->toArray();
    }

    #[Computed]
    public function isManager(): bool
    {
        return $this->user->isDeptHead();
    }

    #[Computed]
    public function latestTest(): ?array
    {
        return $this->recentTests->first()?->only(['mind_score', 'emotion_score', 'physique_score', 'soul_score', 'overall_score', 'completed_at']);
    }

    #[Computed]
    public function sections(): array
    {
        return app(EnergyQuestionService::class)->getQuestions()['sections'];
    }

    #[Computed]
    public function recentTests(): Collection
    {
        return EnergyTest::query()
            ->where('user_id', $this->user->id)
            ->orderByDesc('completed_at')
            ->limit(12)
            ->get();
    }

    #[Computed]
    public function personalHistory(): array
    {
        $service = app(EnergyQuestionService::class);
        $banksByMonth = [];

        return $this->recentTests
            ->map(function (EnergyTest $test) use ($service, &$banksByMonth) {
                $bank = $banksByMonth[$test->month_index] ??= $service->getQuestionsForMonth($test->month_index)['questions'];

                return [
                    'completed_at' => $test->completed_at,
                    'overall' => $test->overall_score,
                    'choices' => collect($test->answers ?? [])
                        ->mapWithKeys(function (array $flags, string $cat) use ($bank) {
                            $chosen = array_filter($flags, fn ($value) => $value === true);

                            return [$cat => array_values(array_intersect_key($bank[$cat] ?? [], $chosen))];
                        })
                        ->filter()
                        ->all(),
                ];
            })
            ->all();
    }

    #[Computed]
    public function teamMembersData(): array
    {
        if (!$this->isManager || !$this->user->profile?->department_id) {
            return [];
        }

        $query = User::query()
            ->with(['profile:user_id,department_id,position', 'latestEnergyTest'])
            ->where('id', '!=', $this->user->id)
            ->whereHas('latestEnergyTest');

        resolve(TeamData::class)->applyRules($query, $this->user);

        $department = $this->user->profile->department_id;
        $pairedByName = config('app.tenant') === 'persol' && $department === 'CP' && !$this->user->isTopExecutive();

        return $query->get()
            ->reject(fn(User $member) => !$pairedByName && $member->profile?->department_id === $department && $member->rank() === $this->user->rank())
            ->map(fn(User $member) => [
                'name' => $member->name,
                'date' => toJalali($member->latestEnergyTest->completed_at, 'j F Y'),
                'scores' => [
                    'physique' => $member->latestEnergyTest->physique_score,
                    'emotion' => $member->latestEnergyTest->emotion_score,
                    'mind' => $member->latestEnergyTest->mind_score,
                    'soul' => $member->latestEnergyTest->soul_score,
                    'overall' => $member->latestEnergyTest->overall_score,
                ],
            ])
            ->values()
            ->toArray();
    }

    #[Computed]
    public function user(): User
    {
        return auth()->user();
    }

    #[On('energy-test-submitted')]
    public function refreshAfterSubmit(): void
    {
        unset($this->history, $this->recentTests, $this->latestTest, $this->companyAverages, $this->teamMembersData, $this->personalHistory);
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.energy.chart.placeholder');
    }

    public function render()
    {
        $presenter = new ChartPresenter();

        return view('livewire.dashboard.energy.chart', [
            'trend' => $presenter->trendHint($this->personalHistory),
            'cooldown' => $presenter->cooldownHint($this->latestTest['completed_at'] ?? null),
            'isManager' => $this->isManager,
            'history' => $this->history,
            'latestTest' => $this->latestTest,
            'companyAverages' => $this->companyAverages,
            'teamMembersData' => $this->teamMembersData,
            'sections' => $this->sections,
            'personalHistory' => $this->personalHistory,
            'presenter' => $presenter,
        ]);
    }
}

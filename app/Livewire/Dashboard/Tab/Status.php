<?php

namespace App\Livewire\Dashboard\Tab;

use App\Enums\PresenceStatus;
use App\Enums\SkillRequestStatus;
use App\Jobs\LogMissingSkillJob;
use App\Livewire\Dashboard\Profile\Actions\EndorseSkillAction;
use App\Livewire\Dashboard\Profile\Actions\RevokeEndorsementAction;
use App\Livewire\Dashboard\Profile\Presentation\SkillPresenter;
use App\Livewire\Dashboard\Profile\Presentation\SkillUserPresenter;
use App\Livewire\Dashboard\Tab\Presentation\StatusPresenter;
use App\Models\Profile;
use App\Models\Skill;
use App\Models\SkillUser;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\PulseService;
use App\Services\OrgFacts;
use App\Services\User\UserKeyGrouper;
use App\Traits\Livewire\SendsSms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Isolate]
#[Lazy]
class Status extends Component
{
    use SendsSms;

    public const PAGE_SIZE = 48;

    public int $perPage = self::PAGE_SIZE;
    public string $activeFilter = 'all';
    public string $activeClassifier = 'all';
    public string $search = '';
    #[Locked]
    public string $view = 'grid';
    public $showAboutModal = false;

    public ?int $skillId = null;
    public string $skillSearch = '';
    public bool $mentorOnly = false;
    public array $loggedSkillSearches = [];
    public ?int $aboutMeUserId = null;
    #[Locked]
    public int $presenceSeenAt = 0;

    private ?array $classifierGroupsRaw = null;

    public function mount(): void
    {
        $this->view = session('status_view_mode') === 'chart' && !tenantOff('status:chart') && !preg_match('/Mobi/i', (string) request()->userAgent()) ? 'chart' : 'grid';

        $skillId = (int) request()->query('skill', 0);

        if ($skillId > 0 && Skill::activeCatalog()->whereKey($skillId)->exists()) {
            $this->skillId = $skillId;
        }
    }

    public function render()
    {
        $skillUserPresenter = new SkillUserPresenter();
        $skillUserPresenter->preloadEndorsers($this->aboutMeSkills);

        return view('livewire.dashboard.tab.status', [
            'skillUserPresenter' => $skillUserPresenter,
            'skillPresenter' => new SkillPresenter(),
            'statusPresenter' => new StatusPresenter(),
        ]);
    }

    public function placeholder(): \Illuminate\View\View
    {
        return view('livewire.dashboard.tab.status.placeholder');
    }

    #[On('presence-changed')]
    public function onPresenceChanged(): void
    {
        if ($this->presenceSeenAt > 0 && now()->timestamp - $this->presenceSeenAt < PulseService::REDRAW_SECONDS) {
            $this->skipRender();

            return;
        }

        $this->presenceSeenAt = now()->timestamp;
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'activeFilter', 'activeClassifier', 'mentorOnly', 'skillId', 'skillSearch'], true)) {
            $this->perPage = self::PAGE_SIZE;
        }
    }

    public function loadMore(): void
    {
        $this->perPage += self::PAGE_SIZE;
    }

    public function setFilter(string $filter)
    {
        $this->activeFilter = $this->activeFilter === $filter ? 'all' : $filter;
        $this->perPage = self::PAGE_SIZE;
    }

    public function toggleView(string $view, bool $persist = true): void
    {
        if (!in_array($view, ['grid', 'chart'], true) || tenantOff("status:{$view}")) {
            return;
        }

        $this->view = $view;

        if ($persist) {
            session(['status_view_mode' => $view]);
        }
    }

    public function selectSkill(int $skillId): void
    {
        $this->skillId = $skillId;
        $this->skillSearch = '';
        $this->perPage = self::PAGE_SIZE;
        $this->resetSkillComputeds();
    }

    public function clearSkillFilter(): void
    {
        $this->skillId = null;
        $this->skillSearch = '';
        $this->mentorOnly = false;
        $this->perPage = self::PAGE_SIZE;
        $this->resetSkillComputeds();
    }

    public function searchSkill(): void
    {
        $term = $this->normalizedSkillSearch();

        $this->skillId = null;
        $this->perPage = self::PAGE_SIZE;
        $this->resetSkillComputeds();

        if ($term === '' || in_array($term, $this->loggedSkillSearches, true)) {
            return;
        }

        if ($this->skillCandidates->isNotEmpty()) {
            return;
        }

        $this->loggedSkillSearches[] = $term;
        LogMissingSkillJob::dispatch($term);
    }

    public function openAboutMe(int $userId): bool
    {
        $previousId = $this->aboutMeUserId;
        $this->aboutMeUserId = $userId;
        $this->showAboutModal = true;
        unset($this->aboutMeUser);

        if ($this->aboutMeUser === null) {
            $this->aboutMeUserId = $previousId;
            $this->showAboutModal = false;
            unset($this->aboutMeUser);

            return false;
        }
        unset($this->aboutMeSkills, $this->aboutMeDirectReports);

        return true;
    }

    public function endorse(int $skillUserId, EndorseSkillAction $action): void
    {
        $this->runSkillAction(
            $skillUserId,
            fn (SkillUser $su, $user) => $action->execute($su, $user),
            'مهارت با موفقیت تأیید شد.'
        );
    }

    public function revokeEndorsement(int $skillUserId, RevokeEndorsementAction $action): void
    {
        $this->runSkillAction(
            $skillUserId,
            fn (SkillUser $su, $user) => $action->execute($su, $user),
            'تأیید شما لغو شد.'
        );
    }

    private function runSkillAction(int $skillUserId, callable $action, string $successMessage): void
    {
        try {
            $skillUser = SkillUser::query()->findOrFail($skillUserId);

            if (!User::query()->visibleOnBoard()->whereKey($skillUser->user_id)->exists()) {
                abort(403, 'این عملیات مجاز نیست.');
            }

            $action($skillUser, Auth::user());
        } catch (HttpException $e) {
            $this->dispatch('toast', message: $e->getMessage() ?: 'این عملیات مجاز نیست.', type: 'error');
            return;
        } catch (ModelNotFoundException $e) {
            $this->dispatch('toast', message: 'این مهارت دیگر موجود نیست.', type: 'error');
            return;
        } catch (\Exception $e) {
            report($e);

            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            return;
        }

        unset($this->aboutMeSkills);

        $this->dispatch('toast', message: $successMessage, type: 'success');
    }

    private function resetSkillComputeds(): void
    {
        unset($this->skillCandidates, $this->selectedSkill);
    }

    private function normalizedSkillSearch(): string
    {
        return trim(preg_replace('/\s+/', ' ', $this->skillSearch));
    }

    #[Computed]
    public function skillCandidates()
    {
        $term = $this->normalizedSkillSearch();

        if ($term === '' || $this->skillId !== null) {
            return collect();
        }

        return Skill::activeCatalog()
            ->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('name_en', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    #[Computed]
    public function selectedSkill(): ?Skill
    {
        return $this->skillId !== null ? Skill::activeCatalog()->find($this->skillId) : null;
    }

    #[Computed]
    public function aboutMeUser(): ?User
    {
        if ($this->aboutMeUserId === null || !$this->showAboutModal) {
            return null;
        }

        return User::query()->with('profile.department')->visibleOnBoard()->find($this->aboutMeUserId);
    }

    #[Computed]
    public function aboutMeSkills()
    {
        if ($this->aboutMeUserId === null || !$this->showAboutModal) {
            return collect();
        }

        return SkillUser::with(['skill', 'user'])
            ->where('user_id', $this->aboutMeUserId)
            ->where('status', SkillRequestStatus::Approved)
            ->where('is_private', false)
            ->get();
    }

    #[Computed]
    public function classifierGroups(): array
    {
        return ModelCacheVersion::remember(
            User::class,
            'status_classifier_groups',
            now()->addSeconds(ModelCacheVersion::defaultSeconds()),
            fn () => collect($this->rawClassifierGroups())
                ->reject(fn (array $g) => UserKeyGrouper::isHidden($g['norm']))
                ->mapWithKeys(fn (array $g) => [
                    $g['norm'] => [
                        'label' => $g['label'],
                        'values' => UserKeyGrouper::distinctValues($g['variants']),
                    ],
                ])
                ->all()
        );
    }

    #[Computed]
    public function todaysOccasions(): array
    {
        $ids = OrgFacts::todaysOccasions()->keys();

        if ($ids->isEmpty()) {
            return [];
        }

        $rankOrder = implode("','", array_reverse(array_keys(User::RANKS)));

        return User::query()
            ->with('profile.department')
            ->visibleOnBoard()
            ->whereIn('users.id', $ids)
            ->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
            ->select('users.*')
            ->orderByRaw("FIELD(profiles.position, '{$rankOrder}') DESC")
            ->orderByDesc('users.last_seen')
            ->orderBy('users.id')
            ->get()
            ->map(fn (User $user) => ['user' => $user, 'type' => $user->profile?->todaysOccasionType()])
            ->filter(fn (array $o) => $o['type'] !== null)
            ->map(fn (array $o) => ['user' => $o['user'], 'type' => $o['type'], 'tone' => Profile::occasionTone($o['type'])])
            ->values()
            ->all();
    }

    #[Computed]
    public function stats()
    {
        $counts = User::query()
            ->visibleOnBoard()
            ->when($this->search !== '', fn (Builder $query) => $query->search($this->search))
            ->when($this->activeClassifier !== 'all', fn (Builder $query) => $this->applyClassifier($query))
            ->selectRaw('presence, count(*) as count')
            ->toBase()
            ->groupBy('presence')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->presence => $row->count])
            ->all();

        return collect(PresenceStatus::cases())
            ->mapWithKeys(fn (PresenceStatus $s) => [$s->value => $counts[$s->value] ?? 0])
            ->all();
    }

    #[Computed]
    public function users()
    {
        return $this->usersQuery()->get();
    }

    public function updatedPerPage(): void
    {
        $this->perPage = max($this->perPage, self::PAGE_SIZE);
    }

    #[Computed]
    public function gridFetch()
    {
        User::primeTodaysDeskCache();

        return $this->usersQuery()->limit($this->perPage + 1)->get();
    }

    #[Computed]
    public function gridUsers()
    {
        return $this->gridFetch->take($this->perPage);
    }

    #[Computed]
    public function hasMoreUsers(): bool
    {
        return $this->gridFetch->count() > $this->perPage;
    }

    private function usersQuery(): Builder
    {
        $skillId = $this->skillId;
        $mentorOnly = $this->mentorOnly;

        return User::query()
            ->with(['profile.department', 'profile.details' => fn ($q) => $q->whereIn('key', ['unit', 'section', 'display_title', 'rank_order'])])
            ->visibleOnBoard()
            ->when($this->activeFilter !== 'all', fn (Builder $query) => $query->where('presence', $this->activeFilter))
            ->when($this->activeClassifier !== 'all', fn (Builder $query) => $this->applyClassifier($query))
            ->when($this->search !== '', fn (Builder $query) => $query->search($this->search))
            ->when(
                $skillId !== null,
                fn (Builder $query) => $query
                    ->join('skill_user as su', function ($join) use ($skillId, $mentorOnly) {
                        $join->on('su.user_id', '=', 'users.id')
                            ->where('su.skill_id', '=', $skillId)
                            ->where('su.status', '=', SkillRequestStatus::Approved->value)
                            ->where('su.is_private', '=', false)
                            ->when($mentorOnly, fn ($j) => $j->where('su.is_mentoring', '=', true));
                    })
                    ->addSelect([
                        'users.*',
                        'su.endorsements_count as skill_tier_endorsements_count',
                        'su.last_used_at as skill_tier_last_used_at',
                    ])
                    ->orderByRaw('(su.endorsements_count >= ?) DESC', [SkillUser::ENDORSEMENT_SATURATION_CAP])
                    ->orderByRaw('(su.last_used_at IS NOT NULL AND su.last_used_at >= ?) DESC', [now()->subDays(SkillUser::ACTIVE_WINDOW_DAYS)])
                    ->orderByRaw('LEAST(su.endorsements_count, ?) DESC', [SkillUser::ENDORSEMENT_SATURATION_CAP])
                    ->orderByDesc('su.last_used_at'),
                function (Builder $query) {
                    $rankOrder = implode("','", array_reverse(array_keys(User::RANKS)));

                    $query->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
                        ->select('users.*')
                        ->orderByRaw("FIELD(profiles.position, '{$rankOrder}') DESC")
                        ->orderByDesc('users.last_seen');
                },
            )
            ->orderBy('users.id');
    }

    #[Computed]
    public function orgTree(): array
    {
        return (new StatusPresenter())->orgTree($this->users);
    }

    #[Computed]
    public function orgViewData(): array
    {
        return (new StatusPresenter())->chartData($this->orgTree, $this->users);
    }

    #[Computed]
    public function aboutMeDirectReports()
    {
        if ($this->aboutMeUserId === null || !$this->showAboutModal || tenantOff('status:chart')) {
            return collect();
        }

        $me = $this->aboutMeUser;

        if ($me === null) {
            return collect();
        }

        if ($me->rank() === 1) {
            return (new StatusPresenter())->directReports($this->orgTree, $me);
        }

        return $this->departmentReports($me);
    }

    private function departmentReports(User $me): Collection
    {
        $code = $me->profile?->department?->code;

        $members = User::query()
            ->with(['profile.department', 'profile.details' => fn ($q) => $q->whereIn('key', ['unit', 'section', 'display_title', 'rank_order'])])
            ->visibleOnBoard()
            ->when(
                $code === null,
                fn (Builder $q) => $q->whereDoesntHave('profile.department'),
                fn (Builder $q) => $q->whereHas('profile.department', fn (Builder $d) => $d->where('code', $code)),
            )
            ->get()
            ->filter(fn (User $u) => $u->rank() !== 1)
            ->sortBy(fn (User $u) => [$u->orderRank(), $u->name])
            ->values();

        if ($members->isEmpty() || $members->first()->id !== $me->id) {
            return $members
                ->slice(1)
                ->filter(fn (User $u) => $u->rank() > $me->rank())
                ->values();
        }

        return $members->slice(1)->values();
    }

    private function applyClassifier(Builder $query): Builder
    {
        [$norm, $value] = array_pad(explode('|', $this->activeClassifier, 2), 2, '');

        if (UserKeyGrouper::isHidden($norm)) {
            return $query;
        }

        $group = collect($this->rawClassifierGroups())->firstWhere('norm', $norm);

        return $group ? UserKeyGrouper::applyFilter($query, $group['variants'], $value) : $query;
    }

    private function rawClassifierGroups(): array
    {
        if ($this->classifierGroupsRaw === null) {
            $this->classifierGroupsRaw = collect(UserKeyGrouper::map())->all();
        }

        return $this->classifierGroupsRaw;
    }
}

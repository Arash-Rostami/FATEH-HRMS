<?php

namespace App\Models\Concerns;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

trait HasTicketRouting
{
    protected array $actionRecipientsMemo = [];

    public function effectiveTargetDepartment(): ?string
    {
        return $this->targetDepartmentId ?: static::defaultTargetDepartment();
    }

    public function assignableUsers(): Builder
    {
        $target = $this->effectiveTargetDepartment();

        return User::visibleOnBoard()->when(
            $target,
            fn(Builder $q) => $q->whereHas('profile', fn(Builder $pq) => $pq->where('department_id', $target)),
            fn(Builder $q) => $q->whereRaw('1 = 0'),
        );
    }

    public function currentActionRecipient(): ?User
    {
        return $this->currentActionRecipients()->first();
    }

    public function currentActionRecipients(): Collection
    {
        return $this->actionRecipientsMemo[$this->actionRecipientsKey()] ??= match (true) {
            $this->status === 'open' => $this->openActionRecipients(),
            $this->status === 'in-progress' => collect([$this->assignee])->filter(),
            $this->isAwaitingRating() => collect([$this->requester])->filter(),
            default => collect(),
        };
    }

    private function actionRecipientsKey(): string
    {
        return "{$this->status}:" . ($this->assigned_to ?? '-') . ':' . ($this->effectiveTargetDepartment() ?? '-') . ':' . (int) $this->isAwaitingRating();
    }

    private function openActionRecipients(): Collection
    {
        $target = $this->effectiveTargetDepartment();
        $recipients = $target ? User::headsOfDepartment($target) : collect();

        if ($recipients->isEmpty() && $target && Department::freeAssignment($target)) {
            $recipients = User::whereIn('id', User::getCachedDepartmentOptions($target)->keys()->all())
                ->get()
                ->reject(fn($u) => $u->id === $this->requester_id)
                ->values();
        }

        return $recipients;
    }

    public function isActionRecipient(User $user): bool
    {
        return $this->currentActionRecipients()->contains('id', $user->id);
    }

    public function isAwaitingRating(): bool
    {
        return $this->status === 'closed'
            && $this->satisfaction_score === null
            && $this->action_result !== static::WITHDRAWN_RESULT;
    }

    public static function defaultTargetDepartment(): ?string
    {
        return collect(['PS', 'BS'])
            ->first(fn($dept) => User::headsOfDepartment($dept)->isNotEmpty());
    }

    public function stateParticipants(?string $event = null): array
    {
        $created = $event === 'created';
        $loaded = $created ? $this->getAttributes() : $this->getRawOriginal();
        $required = $created ? ['requester_id', 'extra'] : ['requester_id', 'assigned_to', 'extra'];

        if (array_diff($required, array_keys($loaded))) {
            return [];
        }

        $departments = [$this->effectiveTargetDepartment()];

        if (! $created) {
            $departments[] = $this->getOriginal('extra')['target_department'] ?? static::defaultTargetDepartment();
        }

        return [
            $this->requester_id,
            $this->assigned_to,
            $this->getOriginal('requester_id'),
            $this->getOriginal('assigned_to'),
            ...collect($departments)->filter()->unique()
                ->flatMap(fn(string $code) => User::getCachedDepartmentOptions($code)->keys())
                ->all(),
        ];
    }

    public static function hasUnclosedActionFor(int $userId): bool
    {
        $user = auth()->id() === $userId ? auth()->user() : User::find($userId);

        return $user ? static::query()->actionableBy($user)->exists() : false;
    }

    public function scopeActionableBy(Builder $query, User $user): Builder
    {
        $deptCode = $user->profile?->department_id;
        $isHead = $deptCode && $user->isHeadOfDepartment($deptCode);
        $isFreeDept = $deptCode && $user->isVisibleOnBoard() && Department::freeAssignment($deptCode);

        return $query->where(function (Builder $q) use ($user, $isHead, $isFreeDept, $deptCode) {
            $q->where(fn(Builder $sq) => $sq->where('assigned_to', $user->id)->where('status', 'in-progress'))
                ->orWhere(fn(Builder $sq) => $sq->awaitingRatingBy($user->id));

            if ($isHead) {
                $q->orWhere(fn(Builder $sq) => $sq->where('status', 'open')->targetedAt($deptCode));
            }

            if ($isFreeDept) {
                $q->orWhere(fn(Builder $sq) => $sq->where('status', 'open')->targetedAt($deptCode)->where('requester_id', '!=', $user->id));
            }
        });
    }

    public function scopeAwaitingRatingBy(Builder $query, int $userId): Builder
    {
        return $query->where('requester_id', $userId)
            ->where('status', 'closed')
            ->whereNull('satisfaction_score')
            ->where(fn(Builder $q) => $q->whereNull('action_result')->orWhere('action_result', '!=', static::WITHDRAWN_RESULT));
    }

    public function scopeTargetedAt(Builder $query, string $deptCode): Builder
    {
        return $query->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(extra, '$.target_department')), ?) = ?", [
            static::defaultTargetDepartment(),
            $deptCode,
        ]);
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

trait HasFormPublishing
{
    public function scopeWaitingForPublishApproval(Builder $query, User $user): void
    {
        if (!FormAccessPolicy::isEligible($user)) {
            $query->whereKey([]);

            return;
        }

        $query->whereNull('root_id')->whereJsonContains('awaiting->left', $user->id)->where('awaiting->by', '!=', $user->id);
    }

    public function hasUnpublishedChanges(): bool
    {
        return !$this->live_id
            || $this->title !== $this->live->title
            || self::canonical($this->publishable($this)) !== self::canonical($this->publishable($this->live));
    }

    private function publishable(self $form): array
    {
        return [
            'audience' => $form->audience,
            'settings' => $form->settings ?? [],
            'definition' => Arr::except($form->definition ?? [], 'retired'),
        ];
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) return $value;
        if (!array_is_list($value)) ksort($value);

        return array_map(self::canonical(...), $value);
    }
}

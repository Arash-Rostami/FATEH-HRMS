<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\User;
use App\Services\Form\FieldCatalog;
use App\Services\Menu\StateService;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PublishFormAction
{
    public const STALE_FORM = 409;

    public function __construct(private readonly FieldCatalog $catalog)
    {
    }

    public function execute(Form $root, User $actor, int $expectedLockVersion): Form
    {
        return DB::transaction(function () use ($root, $actor, $expectedLockVersion) {
            $fresh = Form::query()->whereKey($root->id)->lockForUpdate()->first();

            if (!$fresh || !FormAccessPolicy::canBuild($actor) || $fresh->root_id !== null || $fresh->is_template) {
                throw new RuntimeException(__('resources/form/strings.errors.not_allowed'));
            }

            if ($fresh->lock_version !== $expectedLockVersion) {
                throw new RuntimeException(__('resources/form/strings.errors.stale'), self::STALE_FORM);
            }

            $definition = $fresh->definition;
            $previous = $fresh->live?->definition;
            $errors = $this->catalog->errors($definition, $fresh->settings ?? [], $previous);

            if ($errors) {
                throw ValidationException::withMessages(['definition' => $errors]);
            }

            $audience = $this->audience($fresh->audience);
            $definition['retired'] = array_diff_key($this->catalog->types($previous['fields'] ?? []), $this->catalog->types($definition['fields']))
                + ($previous['retired'] ?? []);
            $reaudienced = $fresh->live && $fresh->live->audience != $audience;
            $version = (int) Form::query()->where('root_id', $fresh->id)->max('version') + 1;

            $revision = Form::create([
                ...$fresh->only(['title', 'settings']),
                'audience' => $audience,
                'definition' => $definition,
                'root_id' => $fresh->id,
                'version' => $version,
                'user_id' => $actor->id,
            ]);

            $fresh->update([
                'live_id' => $revision->id,
                'audience' => $audience,
                'definition' => $definition,
                'history' => [...($fresh->history ?? []), ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'publish', 'version' => $version]],
                'lock_version' => $fresh->lock_version + 1,
            ]);
            $root->setRawAttributes($fresh->getAttributes(), true);
            $root->unsetRelation('live')->unsetRelation('revisions');

            if ($reaudienced) $this->refreshReturned($fresh);

            return $revision;
        }, 3);
    }

    private function refreshReturned(Form $root): void
    {
        $ids = $root->submissions()->where('status', FormSubmissionStatus::Returned)->distinct()->pluck('user_id')->all();

        if ($ids) DB::afterCommit(static fn() => StateService::refreshUsersOrFlush($ids));
    }

    private function audience(mixed $audience): array
    {
        $list = fn(string $key) => is_array($audience[$key] ?? null) && array_is_list($audience[$key]) ? $audience[$key] : [];
        $users = array_filter($list('users'), fn($id) => (is_int($id) || (is_string($id) && ctype_digit($id))) && (int) $id > 0);
        $departments = array_filter($list('departments'), fn($code) => is_string($code) && filled($code));

        return [
            'all' => filter_var($audience['all'] ?? false, FILTER_VALIDATE_BOOL),
            'users' => array_values(array_unique(array_map('intval', $users))),
            'departments' => array_values(array_unique($departments)),
        ];
    }
}

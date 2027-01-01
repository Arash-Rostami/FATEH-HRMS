<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\User;
use App\Services\Form\FieldCatalog;
use App\Services\Menu\StateService;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PublishFormAction
{
    public const STALE_FORM = 409;

    public function __construct(private readonly FieldCatalog $catalog)
    {
    }

    public function execute(Form $root, User $actor, int $expectedLockVersion): ?Form
    {
        return DB::transaction(function () use ($root, $actor, $expectedLockVersion) {
            $fresh = Form::query()->whereKey($root->id)->lockForUpdate()->first();

            if (!$fresh || !FormAccessPolicy::canEditForm($actor) || $fresh->root_id !== null || $fresh->is_template) {
                throw new RuntimeException(__('resources/form/strings.errors.not_allowed'));
            }

            if ($fresh->lock_version !== $expectedLockVersion) {
                throw new RuntimeException(__('resources/form/strings.errors.stale'), self::STALE_FORM);
            }

            if ($fresh->awaiting) {
                throw new RuntimeException(__('resources/form/strings.errors.already_waiting'));
            }

            $approvers = $fresh->settings['publish_approver_ids'] ?? [];

            if (in_array($actor->id, $approvers, true)) {
                throw new RuntimeException(__('resources/form/strings.errors.own_publish_approval'));
            }

            $revision = null;

            if ($approvers) {
                $this->request($fresh, $actor, $approvers);
            } else {
                $revision = $this->publish($fresh, $actor->id);
            }

            $root->setRawAttributes($fresh->getAttributes(), true);
            $root->unsetRelation('live')->unsetRelation('revisions');

            return $revision;
        }, 3);
    }

    public function finalize(int $formId, string $token, User $actor): Form
    {
        return DB::transaction(function () use ($formId, $token, $actor) {
            $root = FillRules::lockPublishRequest($formId, $token, $actor);

            $left = array_values(array_diff($root->awaiting['left'], [$actor->id]));
            $step = ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'publish_approved'];

            if ($left) {
                $root->update([
                    'awaiting' => [...$root->awaiting, 'left' => $left],
                    'history' => [...($root->history ?? []), $step],
                ]);

                return $root;
            }

            try {
                $this->publish($root, $root->awaiting['by'], [$step]);
            } catch (ValidationException) {
                throw FillRules::fail('publish_invalid');
            }

            return $root;
        }, 3);
    }

    private function publish(Form $fresh, int $userId, array $history = []): Form
    {
        $this->validate($fresh);

        $definition = $fresh->definition;
        $previous = $fresh->live?->definition;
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
            'user_id' => $userId,
        ]);

        $fresh->update([
            'live_id' => $revision->id,
            'audience' => $audience,
            'definition' => $definition,
            'awaiting' => null,
            'history' => [...($fresh->history ?? []), ...$history, ['at' => now()->toIso8601String(), 'by' => $userId, 'action' => 'publish', 'version' => $version]],
            'lock_version' => $fresh->lock_version + 1,
        ]);

        if ($reaudienced) $this->refreshReturned($fresh);

        return $revision;
    }

    private function request(Form $fresh, User $actor, array $approvers): void
    {
        $this->validate($fresh);

        $at = now()->toIso8601String();

        $fresh->update([
            'awaiting' => ['token' => Str::random(20), 'by' => $actor->id, 'at' => $at, 'left' => array_values($approvers)],
            'history' => [...($fresh->history ?? []), ['at' => $at, 'by' => $actor->id, 'action' => 'publish_requested', 'title' => $fresh->title]],
            'lock_version' => $fresh->lock_version + 1,
        ]);
    }

    private function validate(Form $fresh): void
    {
        $errors = $this->catalog->errors($fresh->definition, $fresh->settings ?? [], $fresh->live?->definition);

        if ($errors) {
            throw ValidationException::withMessages(['definition' => $errors]);
        }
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

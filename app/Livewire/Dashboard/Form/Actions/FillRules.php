<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class FillRules
{
    public static function fail(string $error, string $key = 'form'): ValidationException
    {
        return ValidationException::withMessages([$key => __("resources/form/strings.errors.{$error}")]);
    }

    public static function lockDraft(FormSubmission $draft, User $user): FormSubmission
    {
        if (!FormAccessPolicy::isEligible($user)) throw self::fail('not_allowed');

        $current = FormSubmission::query()->lockForUpdate()->find($draft->getKey());

        if (!$current || $current->user_id !== $user->id) throw self::fail('not_allowed');
        if ($current->status !== FormSubmissionStatus::Draft) throw self::fail('stale');

        return $current;
    }

    public static function lock(FormSubmission $submission, bool $takesSlot = false): array
    {
        if ($takesSlot) User::query()->whereKey($submission->user_id)->lockForUpdate()->value('id');

        $root = self::root($submission->form_id, true);

        return [FormSubmission::query()->lockForUpdate()->findOrFail($submission->getKey()), $root];
    }

    public static function lockNew(int $formId, User $user, ?int $revisionId, ?int $lastSent): array
    {
        User::query()->whereKey($user->id)->lockForUpdate()->value('id');

        $root = self::root($formId, true);

        if (!FormAccessPolicy::canFill($root, $user)) throw self::fail('not_allowed');
        if ($revisionId !== null && $revisionId !== (int) $root->live_id) throw self::fail('revision_moved');
        if ($lastSent !== null && FormSubmission::lastSentId($user->id, $formId) > $lastSent) throw self::fail('sent_elsewhere');

        return [new FormSubmission(), $root];
    }

    public static function lockEditable(FormSubmission $submission, User $user, ?int $revisionId, bool $takesSlot = false): array
    {
        [$current, $root] = self::lock($submission, $takesSlot);

        if (!FormAccessPolicy::isEligible($user) || $current->user_id !== $user->id) throw self::fail('not_allowed');

        $returned = $current->status === FormSubmissionStatus::Returned;

        if ($returned) {
            if (!FormAccessPolicy::canResubmit($current, $user)) throw self::fail('not_allowed');
        } elseif ($current->status !== FormSubmissionStatus::Draft) {
            throw self::fail('stale');
        } elseif (!FormAccessPolicy::canFill($root, $user)) {
            throw self::fail('not_allowed');
        }

        if (($returned || $revisionId !== null) && $revisionId !== (int) $root->live_id) throw self::fail('revision_moved');

        return [$current, $root];
    }

    public static function lockPublishRequest(int $formId, string $token, User $actor): Form
    {
        $root = Form::query()->whereKey($formId)->lockForUpdate()->first();

        if (!$root || !FormAccessPolicy::isEligible($actor)) throw self::fail('not_allowed');
        if (($root->awaiting['token'] ?? null) !== $token) throw self::fail('publish_moved');
        if (!FormAccessPolicy::canApprovePublish($root, $actor)) throw self::fail('not_allowed');

        return $root;
    }

    public static function root(int $id, bool $shared = false): Form
    {
        return Form::query()
            ->when($shared, fn($query) => $query->sharedLock())
            ->findOrFail($id, ['id', 'live_id', 'history']);
    }

    public static function directory(int $id): string
    {
        return "forms/{$id}";
    }

    public static function ownsPath(string $path, int $id): bool
    {
        return !str_contains($path, '..') && str_starts_with($path, self::directory($id) . '/');
    }

    public static function files(array $answers): array
    {
        $files = [];

        foreach ($answers as $key => $value) {
            foreach (is_array($value) ? $value : [] as $item) {
                if (isset($item['_id'])) {
                    foreach ($item as $child => $list) {
                        foreach (is_array($list) ? $list : [] as $file) {
                            if (isset($file['path'])) $files[$file['id']] = ["{$key}.{$item['_id']}.{$child}", $file];
                        }
                    }
                } elseif (isset($item['path'])) {
                    $files[$item['id']] = [$key, $item];
                }
            }
        }

        return $files;
    }

    public static function hydrate(array $definition, array $answers, array $stored): array
    {
        return self::resolve($definition['fields'] ?? [], $answers, self::files($stored));
    }

    public static function purge(int $id, array $before, array $after): void
    {
        $paths = fn(array $answers) => array_map(fn(array $file) => $file[1]['path'], array_values(self::files($answers)));
        $gone = array_filter(array_diff($paths($before), $paths($after)), fn(string $path) => self::ownsPath($path, $id));

        if ($gone) self::erase($id, $gone = array_values($gone), fn(Filesystem $disk) => $disk->delete($gone));
    }

    public static function erase(int $id, string|array $key, Closure $delete): void
    {
        try {
            if ($delete(Storage::disk('local'))) return;
        } catch (Throwable $e) {
            report($e);
        }

        Log::warning('Form files could not be deleted.', ['submission' => $id, 'key' => $key]);
    }

    private static function resolve(array $fields, array $values, array $files, string $prefix = ''): array
    {
        foreach ($fields as $field) {
            $key = $field['key'];
            if (!isset($values[$key])) continue;

            if ($field['type'] === 'rows') {
                $values[$key] = array_map(fn(array $row) => self::resolve($field['fields'], $row, $files, "{$key}.{$row['_id']}."), $values[$key]);
            } elseif ($field['type'] === 'file') {
                $values[$key] = array_values(array_filter(array_map(
                    fn(string $id) => ($files[$id][0] ?? null) === $prefix . $key ? $files[$id][1] : null,
                    $values[$key],
                )));
                if (!$values[$key]) unset($values[$key]);
            }
        }

        return $values;
    }
}

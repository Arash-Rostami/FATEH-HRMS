<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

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

    public static function root(int $id): Form
    {
        return Form::query()->with('live:id,definition,settings')->findOrFail($id, ['id', 'live_id']);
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

        if ($gone) Storage::disk('local')->delete(array_values($gone));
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

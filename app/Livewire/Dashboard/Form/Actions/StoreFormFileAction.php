<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Support\FileNamer;
use App\Support\FormAccessPolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StoreFormFileAction
{
    public const MIMES = 'pdf,jpg,jpeg,png,webp,docx,xlsx,txt';

    public const MAX_PER_FIELD = 5;

    public const MAX_TOTAL_KB = 25600;

    public function execute(FormSubmission $draft, string $fieldKey, ?string $rowId, UploadedFile $file, User $user): array
    {
        $path = null;

        try {
            [$current, $meta] = DB::transaction(function () use ($draft, $fieldKey, $rowId, $file, $user, &$path) {
                $current = FillRules::lockDraft($draft, $user);
                $root = FillRules::root($current->form_id);

                if (!FormAccessPolicy::canFill($root, $user)) throw FillRules::fail('not_allowed');

                $rowsKey = $this->rowsKey($root->live->definition['fields'], $fieldKey, $rowId);
                $slot = $rowId === null ? $fieldKey : "{$rowsKey}.{$rowId}.{$fieldKey}";
                $answers = $current->answers ?? [];

                $this->validate($file, $slot, FillRules::files($answers));

                $rows = $rowId === null ? [] : $answers[$rowsKey] ?? [];
                $at = array_search($rowId, array_column($rows, '_id'), true);

                if ($at === false) {
                    if (count($rows) >= AnswerEngine::MAX_ROWS) throw FillRules::fail('file_limit', $slot);
                    $at = count($rows);
                }

                $meta = [
                    'id' => Str::random(13),
                    'name' => mb_substr(trim((string) preg_replace('#[/\\\\\x00-\x1f\x7f]+#', '-', mb_scrub($file->getClientOriginalName()))), 0, 200),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ];

                $path = $file->storeAs(FillRules::directory($current->id), FileNamer::stored('forms', $file), 'local') ?: null;
                if ($path === null) throw FillRules::fail('file_invalid', $slot);
                $meta['path'] = $path;

                if ($rowId === null) {
                    $answers[$fieldKey][] = $meta;
                } else {
                    $rows[$at] ??= ['_id' => $rowId];
                    $rows[$at][$fieldKey][] = $meta;
                    $answers[$rowsKey] = $rows;
                }

                $current->transition(FormSubmissionStatus::Draft, ['answers' => $answers], $user, $draft->lock_version);

                return [$current, $meta];
            });
        } catch (Throwable $e) {
            if ($path !== null) Storage::disk('local')->delete($path);

            throw $e;
        }

        $draft->setRawAttributes($current->getAttributes(), true);

        return $meta;
    }

    private function rowsKey(array $fields, string $fieldKey, ?string $rowId): ?string
    {
        $isFile = fn(array $field) => $field['key'] === $fieldKey && $field['type'] === 'file';

        if ($rowId === null) {
            if (collect($fields)->contains($isFile)) return null;
        } elseif (preg_match(AnswerEngine::ID_PATTERN, $rowId)) {
            $rows = collect($fields)->first(fn(array $field) => $field['type'] === 'rows' && collect($field['fields'])->contains($isFile));
            if ($rows) return $rows['key'];
        }

        throw FillRules::fail('not_allowed');
    }

    private function validate(UploadedFile $file, string $slot, array $files): void
    {
        $validator = Validator::make(
            ['file' => $file],
            ['file' => ['file', 'max:' . config('uploads.image'), 'mimes:' . self::MIMES]],
            ['file.*' => __('resources/form/strings.errors.file_invalid')],
        );

        if ($validator->fails()) throw ValidationException::withMessages([$slot => $validator->errors()->first('file')]);

        $inSlot = count(array_filter($files, fn(array $stored) => $stored[0] === $slot));
        $total = $file->getSize() + array_sum(array_map(fn(array $stored) => $stored[1]['size'], $files));

        if ($inSlot >= self::MAX_PER_FIELD || $total > self::MAX_TOTAL_KB * 1024) throw FillRules::fail('file_limit', $slot);
    }
}

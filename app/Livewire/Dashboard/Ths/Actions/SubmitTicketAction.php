<?php

namespace App\Livewire\Dashboard\Ths\Actions;

use App\Livewire\Dashboard\Ths\Forms\TicketForm;
use App\Models\Ticket;
use App\Models\User;
use App\Support\FileNamer;
use App\Traits\CleansAttachedFiles;
use App\Traits\StoresAttachedFiles;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubmitTicketAction
{
    use CleansAttachedFiles, StoresAttachedFiles;

    public function execute(TicketForm $form): void
    {
        $form->files = array_filter($form->files);

        $form->validate();

        $form->files = array_values($form->files);

        $this->create(auth()->user(), $form->requestType, $form->requestArea, $form->priority, $form->subject, $form->description, $form->targetDepartment, $form->files);
    }

    public function create(User $user, string $requestType, string $requestArea, string $priority, string $subject, string $description, ?string $targetDepartment, array $files = []): Ticket
    {
        $key = 'ths:submit:' . $user->id . ':' . md5($subject);

        if (!Cache::add($key, 1, 10)) {
            throw ValidationException::withMessages(['ticket.subject' => 'درخواستی با همین موضوع چند لحظه پیش ثبت شد.']);
        }

        $stored = [];

        try {
            $stored = $this->storeFiles($files);

            return Ticket::create([
                'request_type' => $requestType,
                'request_area' => $requestArea,
                'priority' => $priority,
                'request_subject' => $subject,
                'description' => $description,
                'requester_files' => $stored ?: null,
                'requester_id' => $user->id,
                'extra' => [
                    'department' => $user->profile?->department_id ?? 'N/A',
                    'target_department' => empty($targetDepartment) || $targetDepartment === 'N/A' ? null : $targetDepartment
                ]
            ]);
        } catch (Throwable $e) {
            Cache::forget($key);
            static::deleteStoredFiles(array_column($stored, 'file'));

            throw $e;
        }
    }

    private function storeFiles(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $meta = static::storeAttachment(
                    $file,
                    'ticket/requester',
                    fn($f) => FileNamer::stored('ths', $f)
                );

                $stored[] = [
                    'file' => $meta['path'],
                    'name' => $meta['name'],
                    'mime' => $meta['mime'],
                    'size' => $meta['size'],
                ];
            }
        } catch (Throwable $e) {
            static::deleteStoredFiles(collect($stored)->pluck('file')->all());

            throw $e;
        }

        return $stored;
    }
}

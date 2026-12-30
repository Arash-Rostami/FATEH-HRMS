<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadFormFileAction
{
    public function execute(User $user, int $id, string $fileId): BinaryFileResponse
    {
        $submission = FormSubmission::query()
            ->with('revision:id,settings')
            ->find($id, ['id', 'user_id', 'revision_id', 'status', 'awaiting', 'answers', 'submitted_at']);

        if (!$submission || !FormAccessPolicy::canView($submission, $user)) throw $this->missing();

        $file = FillRules::files($submission->answers ?? [])[$fileId][1] ?? null;
        $disk = Storage::disk('local');

        if (!$file || !FillRules::ownsPath($file['path'], $submission->id) || !$disk->exists($file['path'])) throw $this->missing();

        return response()->file($disk->path($file['path']))->setContentDisposition(
            $file['mime'] === 'application/pdf' ? 'inline' : 'attachment',
            $file['name']
                ? preg_replace('/\.[^.]*$/u', '', $file['name']) . '.' . pathinfo($file['path'], PATHINFO_EXTENSION)
                : basename($file['path']),
            basename($file['path']),
        );
    }

    private function missing(): RuntimeException
    {
        return new RuntimeException('form_file_missing');
    }
}

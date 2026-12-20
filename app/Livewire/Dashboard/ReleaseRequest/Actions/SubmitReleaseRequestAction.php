<?php

namespace App\Livewire\Dashboard\ReleaseRequest\Actions;

use App\Enums\ReleaseRequestStatus;
use App\Livewire\Dashboard\ReleaseRequest\Forms\ReleaseRequestForm;
use App\Models\ReleaseRequest;
use App\Support\FileNamer;
use App\Traits\StoresAttachedFiles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SubmitReleaseRequestAction
{
    use StoresAttachedFiles;


    public function execute(ReleaseRequestForm $form): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $key = 'release-request:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'form.body' => 'تعداد درخواست‌ها بیش از حد مجاز است. ' . RateLimiter::availableIn($key) . ' ثانیه دیگر تلاش کنید.',
            ]);
        }

        $validated = $form->validate();
        $this->validateAttachments($form);

        $lock = Cache::lock("release-request-submit:{$user->id}", 10);

        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'form.body' => 'درخواست دیگری در حال پردازش است؛ چند لحظه صبر کنید.',
            ]);
        }

        try {
            $normalized = new ReleaseRequest(['title' => $validated['title'], 'body' => $validated['body']]);

            $isDuplicate = ReleaseRequest::where('user_id', $user->id)
                ->where('title', $normalized->title)
                ->where('body', $normalized->body)
                ->exists();

            if ($isDuplicate) {
                throw ValidationException::withMessages([
                    'form.body' => 'شما قبلاً همین درخواست را ثبت کرده‌اید.',
                ]);
            }

            ReleaseRequest::create([
                'user_id'     => (int) $user->id,
                'type'        => $validated['type'],
                'title'       => $validated['title'],
                'body'        => $validated['body'],
                'status'      => ReleaseRequestStatus::Open->value,
                'attachments' => $this->storeAttachments($form),
            ]);

            RateLimiter::hit($key, 3600);
        } finally {
            $lock->release();
        }
    }

    private function storeAttachments(ReleaseRequestForm $form): array
    {
        return collect($form->attachments)
            ->map(fn($file) => static::storeAttachment($file, 'release_request/attachments', fn($f) => FileNamer::stored('release_request', $f)))
            ->values()
            ->all();
    }

    private function validateAttachments(ReleaseRequestForm $form): void
    {
        Validator::make(['attachments' => $form->attachments], [
            'attachments'   => 'array|max:' . config('uploads.max_files.form'),
            'attachments.*' => 'file|max:' . config('uploads.document') . '|mimes:' . uploadMimes('photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet', 'text'),
        ], [
            'attachments.max'     => __('resources/release_request/strings.validation.attachments.max_items', ['count' => convertToPersian((string) config('uploads.max_files.form'))]),
            'attachments.*.max'   => __('resources/release_request/strings.validation.attachments.max_size', ['mb' => convertToPersian((string) (config('uploads.document') / 1024))]),
            'attachments.*.mimes' => __('resources/release_request/strings.validation.attachments.mime_types'),
        ])->validate();
    }
}

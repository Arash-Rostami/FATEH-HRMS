<?php

namespace App\Traits;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

trait StoresAttachedFiles
{
    protected static function storeAttachment(UploadedFile $file, string $directory, Closure|string|null $fileName = null): array
    {
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_BASENAME);
        $mime = $file->getMimeType() ?? $file->getClientMimeType();
        $size = $file->getSize();

        if (Str::startsWith($directory, ['messages/', 'channel_messages/'])) {
            $mime = match (Str::lower(pathinfo($name, PATHINFO_EXTENSION)) . ':' . $mime) {
                'weba:video/webm' => 'audio/webm',
                'm4a:video/mp4', 'm4a:application/mp4' => 'audio/mp4',
                default => $mime,
            };
        }

        $resolvedName = is_callable($fileName) ? $fileName($file) : $fileName;

        $path = $resolvedName !== null
            ? $file->storeAs($directory, $resolvedName, 'public')
            : $file->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException(__('resources/general/strings.errors.file_store_failed'));
        }

        return [
            'path' => $path,
            'name' => $name,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    protected function storeAttachments(array $files, string $directory, Closure|string|null $fileName = null): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = static::storeAttachment($file, $directory, $fileName);
            }
        } catch (Throwable $e) {
            static::deleteStoredFiles($stored);

            throw $e;
        }

        return $stored;
    }
}

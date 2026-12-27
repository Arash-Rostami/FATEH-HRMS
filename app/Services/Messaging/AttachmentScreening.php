<?php

namespace App\Services\Messaging;

class AttachmentScreening
{
    public static function voiceSeconds(string $name): int
    {
        return preg_match('/^voice-message-(\d{1,3})s-/', $name, $match) ? (int) $match[1] : 0;
    }

    public static function isRecording(string $name): bool
    {
        return (bool) preg_match('/^voice-message-(?:\d{1,3}s-)?\d+\.(?:m4a|weba)$/', $name);
    }

    public static function voiceLabel(array $file): ?string
    {
        if (!str_starts_with($file['mime'] ?? '', 'audio/') || !self::isRecording($file['name'] ?? '')) {
            return null;
        }

        $seconds = self::voiceSeconds($file['name']);

        return $seconds ? 'پیام صوتی · ' . convertToPersian(sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60)) : 'پیام صوتی';
    }

    public static function rules(): array
    {
        return [
            'accept' => explode(',', uploadMimes('photo', 'gif', 'webp', 'pdf', 'word', 'sheet', 'slides', 'archive', 'video', 'audio', 'text') . ',jfif,jpe'),
            'maxBytes' => (int) config('uploads.document') * 1024,
            'msg' => [
                'type' => 'این نوع فایل پذیرفته نمی‌شود. آن را فشرده (ZIP) کنید و دوباره بفرستید.',
                'size' => 'حجم هر فایل باید حداکثر ' . convertToPersian((string) intdiv((int) config('uploads.document'), 1024)) . ' مگابایت باشد. فایل کوچک‌تری انتخاب کنید.',
            ],
        ];
    }
}

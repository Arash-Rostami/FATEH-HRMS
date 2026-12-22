<?php

namespace App\Services\Menu\Notifications;

use App\Models\Photo;
use App\Models\User;
use App\Services\Menu\Contracts\MenuNudge;

class PhotoNudge implements MenuNudge
{
    public function badgeSuppressesCreate(): bool
    {
        return false;
    }

    public function body($subject, User $user): string
    {
        return 'تصویر جدیدی در گالری آپلود شده است.';
    }

    public function for($subject)
    {
        return $subject->audienceUsers();
    }

    public function getKey(): string
    {
        return 'gallery-controller:nudge';
    }

    public function refresh(): bool
    {
        return true;
    }

    public function show($subject, User $user): bool
    {
        return (bool) $subject->active;
    }

    public function title($subject, User $user): string
    {
        return 'تصویر جدید در گالری: ' . $subject->title;
    }

    public function triggers(): array
    {
        return [
            ['class' => Photo::class, 'on' => ['created', 'updated', 'deleted'], 'subject' => null],
        ];
    }

    public function url($subject): ?string
    {
        return route('dashboard', ['tab' => 'gallery', 'open' => $subject->getKey()]);
    }
}

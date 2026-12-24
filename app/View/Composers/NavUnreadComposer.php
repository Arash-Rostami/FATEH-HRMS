<?php

namespace App\View\Composers;

use App\Models\User;
use Illuminate\View\View;

class NavUnreadComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with('navHasUnread', $user ? self::hasUnread($user) : false);
    }

    private static function hasUnread(User $user): bool
    {
        return once(fn () => $user->unreadNotifications()->exists());
    }
}
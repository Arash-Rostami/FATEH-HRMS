<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Symfony\Component\HttpFoundation\Response;

class AdaptLazyLoading
{
    public const COOKIE = 'net-slow';

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.adaptive_lazy') || $request->is('admin', 'admin/*') || ! property_exists(SupportLazyLoading::class, 'disableWhileTesting')) {
            return $next($request);
        }

        $previous = SupportLazyLoading::$disableWhileTesting;

        SupportLazyLoading::$disableWhileTesting = $request->cookies->get(self::COOKIE) !== '1';

        try {
            return $next($request);
        } finally {
            SupportLazyLoading::$disableWhileTesting = $previous;
        }
    }
}

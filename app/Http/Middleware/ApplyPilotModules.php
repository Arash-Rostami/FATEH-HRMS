<?php

namespace App\Http\Middleware;

use App\Services\TenantService;
use Closure;
use Illuminate\Http\Request;

class ApplyPilotModules
{
    public function __construct(private TenantService $tenant)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        if (config('app.pilot') && $this->tenant->applyPilot($request->user())) {
            $this->tenant->abortIfOff($request);
        }

        return $next($request);
    }
}

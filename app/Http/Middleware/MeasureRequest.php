<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MeasureRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.server_timing')) {
            return $next($request);
        }

        $dbMs = 0.0;
        $slowestMs = 0.0;
        $queries = 0;

        DB::listen(function ($query) use (&$dbMs, &$slowestMs, &$queries) {
            $dbMs += $query->time;
            $slowestMs = max($slowestMs, $query->time);
            $queries++;
        });

        $response = $next($request);

        $start = defined('LARAVEL_START') ? LARAVEL_START : $request->server('REQUEST_TIME_FLOAT');

        $response->headers->set('Server-Timing', sprintf(
            'app;dur=%.1f, db;dur=%.1f, slowest;dur=%.1f, queries;desc="%d"',
            (microtime(true) - $start) * 1000,
            $dbMs,
            $slowestMs,
            $queries
        ));

        return $response;
    }
}

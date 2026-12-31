<?php

use App\Http\Middleware\AdaptLazyLoading;
use App\Http\Middleware\ApplyPilotModules;
use App\Http\Middleware\EnsureTenantModuleOn;
use App\Http\Middleware\EnsureUserModulePermission;
use App\Http\Middleware\MeasureRequest;
use App\Http\Middleware\SecureLetterLink;
use App\Http\Middleware\UpdateLastSeen;
use App\Services\ExceptionPresenter;
use Filament\Support\Exceptions\Cancel;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: fn () => Route::middleware('web')->group(base_path('routes/cache.php')),
    )
    ->withBroadcasting(__DIR__ . '/../routes/channels.php', ['middleware' => ['web', 'auth', 'throttle:30,1']])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'module' => EnsureUserModulePermission::class,
            'tenant.on' => EnsureTenantModuleOn::class,
            'letter.link' => SecureLetterLink::class,
        ]);
        $middleware->prependToGroup('web', [MeasureRequest::class]);
        $middleware->appendToGroup('web', [UpdateLastSeen::class, AdaptLazyLoading::class, ApplyPilotModules::class]);
        $middleware->encryptCookies(except: [AdaptLazyLoading::COOKIE]);
        $middleware->validateCsrfTokens(except: ['media/progress', 'media/notes']);

        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\ErrorException $e) {
            if (str_contains($e->getMessage(), 'Utime failed')) {
                return false;
            }
        });

        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->routeIs('ai-report.shared') && $request->user() !== null) {
                return redirect()->route('ai-report')->with('ai-report-notice', 'این پیوند دیگر معتبر نیست. اگر هنوز به گزارش دسترسی دارید، آن را از فهرست «دریافتی» باز کنید.');
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('c/*')) {
                return null;
            }

            $status = $e instanceof ModelNotFoundException ? 404 : ($e instanceof HttpExceptionInterface ? $e->getStatusCode() : null);

            return in_array($status, [404, 429], true) ? response('', $status, SecureLetterLink::HEADERS) : null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            $silent = $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof Halt
                || $e instanceof Cancel;

            if ($silent) {
                return null;
            }

            $isLivewire = $request->hasHeader('x-livewire');

            if (config('app.debug')) {
                return null;
            }

            if (! $isLivewire && ($e instanceof HttpExceptionInterface || $e instanceof ModelNotFoundException)) {
                return null;
            }

            if ($isLivewire && $request->is('admin*')) {
                return null;
            }

            $presented = ExceptionPresenter::present($e);
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            if ($isLivewire) {
                return response()->json([
                    'message' => "{$presented['title']}\n{$presented['body']}",
                ], $status);
            }

            return response()->view('errors.500', [
                'trace_id' => $presented['reference'],
                'heading' => $presented['title'],
                'message' => $presented['body'],
            ], 500);
        });
    })->create();

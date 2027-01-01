# Bootstrap (`bootstrap/app.php`)

## Rules

- Inside a `withMiddleware()` or `withExceptions()` registration closure, call only `env()`. `config()` and `app('config')` throw `ReflectionException: Class "config" does not exist` on every request and every artisan command. Those closures run at kernel construction, before `LoadConfiguration`.
- `trustProxies(at: env('TRUSTED_PROXIES'))` stays on `env()`. Do not route it through `config('app.trusted_proxies')`, even though that key exists for use elsewhere.
- After `config:cache`, `env()` is null unless the value is a real OS or container environment variable. That is the fix. Do not switch the call to `config()`.
- After any edit to this file, run `php artisan --version`. A boot-order mistake is a total outage, not a soft bug.
- `AdaptLazyLoading` is appended to the `web` group after `UpdateLastSeen`. The cookie exception uses `AdaptLazyLoading::COOKIE` only, no `config()` in the closure. The switch is read at request time from `config('app.adaptive_lazy')`. Slow-link rules live in `resources/js/scriptPattern.md` «Slow-link cookie».
- The presenter closure serves Livewire (`x-livewire` header) as JSON `{message: title+"\n"+body}`, toasted by `resources/js/core/livewire-errors.js` (`scriptPattern.md` §18). A full-page load with `app.debug` off renders `errors.500` with `trace_id`, `heading` and `message`. `app.debug` on returns null for both lanes.
- Keep passing through: `HttpExceptionInterface`, `ModelNotFoundException` (it becomes a 404 only after renderables run), `ValidationException`, `AuthenticationException`, and Filament `Halt` / `Cancel`. A new "not an error" type joins this list. Do not render any of them as a 500.
- `$request->is('admin*')` returns null. The toast bridge is not registered on Filament. Removing either half alone degrades the admin panel (`scriptPattern.md` §18).
- `config()` inside the renderable callback body is safe. It runs per request, after boot. Do not move that body into the registration closure.
- The `InvalidSignatureException` renderer is registered before the generic presenter and handles only `ai-report.shared` when the user is logged in. It redirects to `ai-report` with session key `ai-report-notice` and the text «این پیوند دیگر معتبر نیست. اگر هنوز به گزارش دسترسی دارید، آن را از فهرست «دریافتی» باز کنید.» Every other signed-route failure returns null. Do not make this a global signature policy.
- CSRF exceptions for `media/progress` and `media/notes` are literal strings. `sendBeacon()` cannot set `X-CSRF-TOKEN`; the body carries `_token`. Do not try to render `TokenMismatchException` (Laravel converts it to an `HttpException` first). `GuardsJsonEndpoint` answers JSON `419` / `401`.
- `withRouting(api:)` is the only route group besides `web`. `GET /api/module-features` is public on purpose, `Cache-Control: public, max-age=300`, no auth. There is no custom `config/cors.php`, so framework CORS for `api/*` applies. The route goes to `ModuleCatalogController`; the long text is `resources/module-features.json`, merged with `config/modules.php` by `ModuleCatalog`.
- `MeasureRequest` is prepended to `web` as a class reference. It no-ops unless `config('app.server_timing')` is on. The header is `Server-Timing: app;dur, db;dur, slowest;dur, queries;desc`. No SQL text, no bindings. Turn it off after the measuring window. Test: `test_measure_request_…` in `tests/Feature/Middleware/MiddlewareTest.php`.
- Broadcasting is `withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth', 'throttle:30,1']])`. See `contactPattern.md` §6.3d.

## Story

2027-01-02 (moved from Rules): Suppress `Utime failed` with `report()`, not `dontReport()` (`dontReport()` accepts class names only and throws `TypeError` on a closure). Do not copy the diagnosis here; it lives in `temp/chbkn/setup.md` §13.

On 2026-09-08, routing `trustProxies` through `config('app.trusted_proxies')` returned 500 on every page and failed every artisan command. Reverted the same day. The rule above is the whole lesson.

`Utime failed` is a harmless `touch()` miss on hosts without `CAP_FOWNER`. The suppression is cosmetic.

A gitignored `public/module-features.json` can serve the same catalog bytes until a deploy ships the API route. Delete that copy once the route is live (`temp/winterra/paas-setup.md` §1).

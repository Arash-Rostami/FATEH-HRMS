<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Support\FormAccessPolicy;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('form-feed', fn (Request $request) => [
            Limit::perMinute(30)->by(hash('sha256', (string) $request->bearerToken())),
            Limit::perMinute(120)->by($request->ip()),
        ]);

        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid && !FormAccessPolicy::isFeedToken($token)
        );

        RateLimiter::for('icon-miss', fn (Request $request) => [
            Limit::perMinute(20)->by($request->ip()),
            Limit::perMinute(60),
        ]);

        RateLimiter::for('launchpad-file', fn (Request $request) => [
            Limit::perMinute(600)->by((string) $request->route('token')),
            Limit::perMinute(6000)->by($request->ip()),
        ]);

        RateLimiter::for('letter-link', fn (Request $request) => [
            Limit::perMinute(20)->by($request->ip()),
            Limit::perMinute(120),
        ]);

        RateLimiter::for('media-progress', fn (Request $request) => [
            Limit::perMinute(120)->by((string) ($request->user()?->id ?? $request->ip())),
            Limit::perMinute(600)->by($request->ip()),
        ]);

        RateLimiter::for('media-notes', fn (Request $request) => [
            Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip())),
            Limit::perMinute(300)->by($request->ip()),
        ]);

        RateLimiter::for('chat-send', fn (Request $request) => [
            Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())),
            Limit::perMinute(1200)->by($request->ip()),
        ]);

        RateLimiter::for('chat-rewrite', fn (Request $request) => [
            Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip())),
            Limit::perMinute(600)->by($request->ip()),
        ]);

        RateLimiter::for('chat-pulse', fn (Request $request) => [
            Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())),
            Limit::perMinute(8000)->by($request->ip()),
        ]);

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}

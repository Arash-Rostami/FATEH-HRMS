<?php

namespace App\Providers;

use App\Services\TenantService;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/migrated'));

        Event::listen(Logout::class, fn(Logout $event) => $event->user?->markOffline());
        Event::listen(RouteMatched::class, fn (RouteMatched $event) => $this->app->make(TenantService::class)->abortIfOff($event->request));
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantService::class);

        foreach (['ReconcileEdge', 'ReconcileNudge', 'ReconcileReminderDue', 'SendNotifyChunk', 'SendNotifyRule', 'SendReminderSms'] as $name) {
            AliasLoader::getInstance()->alias("App\\Jobs\\{$name}", "App\\Jobs\\{$name}Job");
        }
    }
}

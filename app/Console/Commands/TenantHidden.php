<?php

namespace App\Console\Commands;

use App\Services\TenantService;
use Illuminate\Console\Command;

class TenantHidden extends Command
{
    protected $signature = 'tenant:hidden
        {--all : List every switchable module and view key}
        {--tenant= : Inspect this tenant slug instead of the active one}
        {--every : Inspect every tenant}';

    protected $description = 'Print the modules and views hidden for the active tenant; with --all, every key that can be switched off.';

    public function handle(TenantService $service): int
    {
        $tenants = config('tenants');

        $slugs = $this->option('every')
            ? collect($tenants)->except('_base')->keys()->all()
            : [$this->option('tenant') ?: config('app.tenant')];

        foreach ($slugs as $slug) {
            if ($slug === '_base' || ! isset($tenants[$slug])) {
                $this->error("Unknown tenant: {$slug}");

                return self::FAILURE;
            }

            $this->switchTo($slug);

            $this->line("Tenant: {$slug}");
            $this->line('Hidden: '.(implode(', ', array_keys($service->lookup())) ?: '-'));
        }

        if ($this->option('all')) {
            $this->line('Switchable: '.$this->switchable()->implode(', '));
        }

        return self::SUCCESS;
    }

    private function switchTo(string $slug): void
    {
        if ($slug === config('app.tenant')) {
            return;
        }

        config([
            'app.tenant' => $slug,
            'app.off' => collect(config("tenants.{$slug}.modules", []))
                ->reject()
                ->keys()
                ->all(),
        ]);
    }

    private function switchable()
    {
        return collect(config('modules'))->flatMap(fn (array $module) => [
            $module['id'],
            ...collect($module['views'] ?? [])->skip(1)->map(fn (string $view) => "{$module['id']}:{$view}"),
        ]);
    }
}

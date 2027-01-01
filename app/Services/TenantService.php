<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

final class TenantService
{
    private const DEFAULT_PRIMARY = '#4e5f66';

    private const DEFAULT_HEADER = '#08191e';

    private const NAME_PREFIXES = ['filament.admin.resources.', 'filament.admin.pages.', 'dashboard.tab.', 'dashboard.'];

    private array $memo = [];

    private array $lookups = [];

    private array $css = [];

    private array $signatures = [];

    public function off(string $key): bool
    {
        if (! config('app.off')) {
            return false;
        }

        $lookup = $this->lookup();
        $base = strtok($key, ':');

        return isset($lookup[$key])
            || isset($lookup[$base])
            || isset($lookup[$this->word($key)])
            || isset($lookup[$this->word($base)]);
    }

    public function offKeys(): array
    {
        $keys = array_merge(array_column(config('modules'), 'id'), config('app.off'));

        return array_values(array_filter(array_unique($keys), $this->off(...)));
    }

    public function pilotKeys(): array
    {
        if (!config('app.pilot')) {
            return [];
        }

        $modules = config('modules');
        $pilot = array_flip(array_keys(config('app.pilot')));

        return array_keys($this->withAliases($this->withDependents($pilot, $modules), $modules));
    }

    public function applyPilot(?User $user): bool
    {
        $pilot = config('app.pilot');

        if (!$pilot || !$user || $user->isDeveloper()) {
            return false;
        }

        $department = User::getCachedActiveDeptMap()->get((int) $user->id);
        $hidden = array_keys(array_filter($pilot, fn (array $departments): bool => !in_array($department, $departments, true)));

        if ($hidden === []) {
            return false;
        }

        config(['app.off' => array_values(array_unique([...config('app.off'), ...$hidden]))]);

        return true;
    }

    public function outsidePilot(string $module, array $ids): array
    {
        $departments = config("app.pilot.{$module}");

        if (!$departments) {
            return [];
        }

        $map = User::getCachedActiveDeptMap();
        $outside = array_filter($ids, fn (int $id): bool => !in_array($map->get($id), $departments, true));

        return $outside
            ? User::query()->whereKey($outside)->get(['id', 'role'])->reject(fn (User $user): bool => $user->isDeveloper())->modelKeys()
            : [];
    }

    public function offName(string $name): bool
    {
        if (!config('app.off')) {
            return false;
        }

        foreach (self::NAME_PREFIXES as $prefix) {
            if (str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
                break;
            }
        }

        $slot = strstr($name, '.', true) ?: $name;
        $sub = $slot === 'profile' ? (explode('.', $name)[1] ?? '') : '';

        return $this->off($this->word($slot))
            || $this->off($this->word(strstr($slot, '-', true) ?: $slot))
            || ($sub !== '' && $this->off($this->word($sub === 'tickets' ? 'ths' : $sub)));
    }

    public function abortIfOff(Request $request): void
    {
        if (!config('app.off')) {
            return;
        }

        $name = (string) $request->route()?->getName();
        $names = str_ends_with($name, 'livewire.update')
            ? collect($request->input('components'))
                ->pluck('snapshot')
                ->filter(fn ($snapshot) => is_string($snapshot))
                ->map(fn ($snapshot) => json_decode($snapshot, true)['memo']['name'] ?? '')
                ->filter(fn ($component) => is_string($component))->all()
            : [$name];

        foreach ($names as $component) {
            abort_if($this->offName($component), 404);
        }
    }

    public function lookup(): array
    {
        $key = config('app.tenant').'|'.implode(',', config('app.off')).'|'.count(config('modules'));

        return $this->lookups[$key] ??= $this->resolve();
    }

    public function offCss(): string
    {
        if (!config('app.off')) {
            return '';
        }

        $routes = Route::getRoutes();
        $list = fn (): array => $routes->getRoutes();

        $signature = $this->signatures[$routes->count()] ??= md5(implode(',', array_map(
            fn ($route) => $route->getName().'='.$route->uri(),
            $list(),
        )));

        $key = config('app.tenant').'|'.implode(',', array_keys($this->lookup())).'|'.$signature;

        return $this->css[$key] ??= rescue(
            fn () => Cache::remember('tenant-off-css:'.md5($key), 3600, fn () => $this->selectors($list())),
            fn () => $this->selectors($list()),
            false,
        );
    }

    public function themeCss(): string
    {
        $header = (string)config('app.theme_header_bg');

        return $this->memo['theme|' . $header] ??= $this->build($header);
    }

    public function mailPalette(): array
    {
        $primary = $this->normalize((string) config('app.theme_primary')) ?? self::DEFAULT_PRIMARY;

        return [
            'primary' => $primary,
            'on_primary' => $this->contrast($primary),
            'container' => $this->mix($primary, 0.18, 255),
            'on_container' => $this->mix($primary, 0.8, 0),
        ];
    }

    private function resolve(): array
    {
        $modules = config('modules');
        $off = array_flip(config('app.off'));

        foreach ($modules as $module) {
            if (! empty($module['views'])) {
                unset($off[$module['id'].':'.$module['views'][0]]);
            }
        }

        return $this->withAliases($this->withDependents($off, $modules), $modules);
    }

    private function withDependents(array $off, array $modules): array
    {
        for ($pass = count($modules), $added = true; $added && $pass-- > 0;) {
            $added = false;

            foreach ($modules as $module) {
                if (! isset($off[$module['id']])) {
                    continue;
                }

                foreach ($module['with'] ?? [] as $with) {
                    if (! isset($off[$with])) {
                        $off[$with] = 0;
                        $added = true;
                    }
                }
            }
        }

        return $off;
    }

    private function withAliases(array $off, array $modules): array
    {
        foreach ($modules as $module) {
            if (! isset($off[$module['id']])) {
                continue;
            }

            $words = [$module['id'], $module['nav']['key'] ?? null, $module['nav']['target'] ?? null, ...($module['aliases'] ?? [])];

            foreach (array_filter($words) as $word) {
                $off[$word] = $off[$this->word($word)] = 0;
            }
        }

        return $off;
    }

    private function selectors(array $routes): string
    {
        $selectors = [];

        foreach ($routes as $route) {
            $name = $route->getName();

            if (! $name || ! in_array('GET', $route->methods(), true) || ! $this->offName($name)) {
                continue;
            }

            $uri = $route->uri();
            $prefix = strstr($uri, '{', true);

            if ($prefix === false) {
                $selectors[] = sprintf('a[href$="/%1$s"],a[href*="/%1$s?"],a[href*="/%1$s/"]', addcslashes($uri, '"\\'));
            } elseif ($prefix !== '') {
                $selectors[] = sprintf('a[href*="/%s"]', addcslashes($prefix, '"\\'));
            }
        }

        foreach (config('modules') as $module) {
            if (($module['nav']['type'] ?? null) === 'tab' && $this->off($module['id'])) {
                $selectors[] = sprintf('a[href*="tab=%1$s&"],a[href$="tab=%1$s"]', addcslashes($module['nav']['target'], '"\\'));
            }
        }

        return $selectors ? implode(',', array_unique($selectors)).'{display:none!important}' : '';
    }

    private function word(string $word): string
    {
        $word = str_replace(['-', '_'], '', strtolower($word));

        return match (true) {
            str_ends_with($word, 'ies') => substr($word, 0, -3).'y',
            str_ends_with($word, 's') => substr($word, 0, -1),
            default => $word,
        };
    }

    private function build(string $header): string
    {
        $header = $this->normalize($header);

        if (!$header || $header === self::DEFAULT_HEADER) {
            return '';
        }

        return ":root:not([data-theme]){--header-bg:{$header}}:root.dark:not([data-theme]){--header-bg:{$header}}";
    }

    private function normalize(string $color): ?string
    {
        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/Di', $color)) {
            return null;
        }

        $hex = strtolower(substr($color, 1));

        return '#' . (strlen($hex) === 3 ? preg_replace('/(.)/', '$1$1', $hex) : $hex);
    }

    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(substr($hex, 1), 2));
    }

    private function mix(string $hex, float $weight, int $with): string
    {
        return '#' . implode(array_map(
            fn(int $c) => str_pad(dechex((int)round($c * $weight + $with * (1 - $weight))), 2, '0', STR_PAD_LEFT),
            $this->rgb($hex)
        ));
    }

    private function contrast(string $hex): string
    {
        [$r, $g, $b] = array_map(function (int $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $this->rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b > 0.179 ? '#000000' : '#ffffff';
    }
}

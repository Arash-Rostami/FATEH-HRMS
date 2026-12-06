<?php

namespace App\Livewire\Dashboard\Navbar\Actions;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FetchWeatherAction
{
    private const DEFAULT = ['weather' => '', 'temperature' => 'N/A', 'description' => ''];

    private const FRESH_SECONDS = 1800;

    private const STALE_SECONDS = 21600;

    public function peek(): array
    {
        return Cache::get($this->cacheKey()) ?: self::DEFAULT;
    }

    public function execute(): array
    {
        try {
            return Cache::flexible(
                $this->cacheKey(),
                [self::FRESH_SECONDS, self::STALE_SECONDS],
                fn () => $this->fetch($this->city()),
            );
        } catch (Exception $e) {
            report($e);

            return self::DEFAULT;
        }
    }

    protected function fetch(string $city): array
    {
        return $this->fetchOpenMeteo() ?? $this->fetchOpenWeather($city);
    }

    protected function fetchOpenMeteo(): ?array
    {
        $url = (string) config('services.openmeteo.url');

        if ($url === '') {
            return null;
        }

        try {
            $response = $this->client()->get($url, ['query' => [
                'latitude' => config('services.openmeteo.latitude'),
                'longitude' => config('services.openmeteo.longitude'),
                'current' => 'temperature_2m,weather_code',
                'temperature_unit' => 'celsius',
            ]]);
        } catch (Throwable) {
            return null;
        }

        $current = json_decode((string) $response->getBody(), true)['current'] ?? [];

        if (! isset($current['temperature_2m'], $current['weather_code'])) {
            return null;
        }

        return [
            'weather' => $this->condition((int) $current['weather_code']),
            'temperature' => round($current['temperature_2m']),
            'description' => '',
        ];
    }

    protected function condition(int $code): string
    {
        return match (true) {
            $code <= 1 => 'Clear',
            $code <= 3 => 'Clouds',
            $code <= 48 => 'Fog',
            $code <= 57 => 'Drizzle',
            $code <= 67, $code >= 80 && $code <= 82 => 'Rain',
            $code <= 86 => 'Snow',
            default => 'Thunderstorm',
        };
    }

    private function city(): string
    {
        return config('services.openweather.city', 'Tehran');
    }

    private function cacheKey(): string
    {
        return 'weather.'.Str::slug($this->city());
    }

    private function client(): Client
    {
        return new Client(['timeout' => 5, 'connect_timeout' => 3]);
    }

    protected function fetchOpenWeather(string $city): array
    {
        $keys = array_filter(explode(',', (string) config('services.openweather.keys')));

        if (! $keys) {
            return self::DEFAULT;
        }

        try {
            $response = $this->client()->get(
                config('services.openweather.url', 'http://api.openweathermap.org/data/2.5/weather'),
                ['query' => ['q' => $city, 'appid' => Arr::random($keys), 'units' => 'metric']],
            );
        } catch (Throwable $e) {
            throw new RuntimeException('OpenWeatherMap request failed: '.$e::class.' ('.$e->getCode().')');
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! isset($data['weather'][0]['main'], $data['main']['temp'])) {
            return self::DEFAULT;
        }

        return [
            'weather' => $data['weather'][0]['main'],
            'temperature' => round($data['main']['temp']),
            'description' => $data['weather'][0]['description'] ?? '',
        ];
    }
}

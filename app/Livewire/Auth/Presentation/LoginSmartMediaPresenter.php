<?php

namespace App\Livewire\Auth\Presentation;

use App\Livewire\Dashboard\Navbar\Presentation\HeaderScenePresenter;
use Morilog\Jalali\Jalalian;
use Throwable;

class LoginSmartMediaPresenter
{
    private const SCENES = [
        'scene-nowruz' => 'nowruz',
        'scene-christmas' => 'xmas',
        'scene-rain' => 'rain',
        'scene-drizzle' => 'rain',
        'scene-snow' => 'snow',
    ];

    private const SEASONS = ['spring', 'summer', 'autumn', 'winter'];

    private ?array $media = null;

    public function __construct(private readonly HeaderScenePresenter $header) {}

    public function media(): array
    {
        return $this->media ??= $this->resolve();
    }

    public static function candidates(string $headerScene, int $month): array
    {
        $scene = collect(explode(' ', $headerScene))
            ->map(fn (string $class) => self::SCENES[$class] ?? null)
            ->filter()
            ->first();

        return array_values(array_filter([$scene, self::SEASONS[intdiv($month - 1, 3)]]));
    }

    private function resolve(): array
    {
        if (! config('app.auth_smart')) {
            return [];
        }

        try {
            foreach (self::candidates($this->header->name(), Jalalian::now()->getMonth()) as $scene) {
                $video = tenantSmart(config('app.tenant'), 'video', $scene);

                if ($video) {
                    return ['video' => $video, 'image' => tenantSmart(config('app.tenant'), 'img', $scene)];
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return [];
    }
}

<?php

namespace App\View\Composers;

use App\Livewire\Auth\Presentation\LoginSmartMediaPresenter;
use Illuminate\View\View;

class AuthShellComposer
{
    public function __construct(private readonly LoginSmartMediaPresenter $smart) {}

    public function compose(View $view): void
    {
        $view->with(match ($view->name()) {
            'components.auth.background-layer' => $this->background(),
            'components.auth.card-no-signup' => $this->card(),
            default => $this->layout(),
        });
    }

    private function layout(): array
    {
        $media = $this->smart->media();

        return [
            'videos' => array_map(asset(...), array_values($media ? [$media['video']] : config('app.videos', []))),
        ];
    }

    private function background(): array
    {
        $image = $this->smart->media()['image'] ?? null;

        return [
            'bgImage' => asset($image ?? config('app.background_image')),
            'poster' => $image ? asset($image) : null,
        ];
    }

    private function card(): array
    {
        return [
            'lightLogo' => asset(tenantLogo(false, 'user', true)),
            'darkLogo' => asset(tenantLogo(true, 'user', true)),
            'appName' => config('app.name_en', 'WinterrA'),
        ];
    }
}

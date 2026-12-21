<?php

namespace App\View\Composers;

use Illuminate\View\View;

class ReleaseModulesComposer
{
    public function compose(View $view): void
    {
        if (!($view->getData()['body'] ?? false)) return;

        $checkpoints = collect(config('releases', []))->reverse()->values()->map(function (array $checkpoint, int $index) {
            $newest = $index === 0;

            return array_merge($checkpoint, [
                'newest' => $newest,
                'tone' => $newest ? 'primary' : $checkpoint['color'],
                'badgeTone' => $newest ? 'tertiary' : $checkpoint['color'],
                'chip' => $newest
                    ? 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]'
                    : 'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]',
            ]);
        });

        $view->with([
            'allModules' => collect(config('modules', []))->reject(fn ($module) => tenantOff($module['id'])),
            'checkpoints' => $checkpoints,
        ]);
    }
}

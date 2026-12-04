<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

use App\Enums\TaskStatus;
use App\Traits\Livewire\FormatsMeters;

abstract class TaskPresenter
{
    use FormatsMeters;

    public const LIST_STEP = 10;

    public const TABLE_STEP = 15;

    public const GANTT_STEP = 40;

    public const GANTT_CAP = 200;

    public function columnConfig(): array
    {
        static $config;

        return $config ??= [
            'todo' => [
                'title' => TaskStatus::Todo->getLabel(),
                'icon' => '🧾',
                'tabIcon' => 'assignment',
                'color' => 'primary',
                'ganttBar' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                'ganttFill' => 'bg-[var(--md-sys-color-primary)]',
                'lightGradient' => 'from-rose-500 to-pink-600',
                'darkGradient' => 'from-rose-700 to-pink-800',
                'bar' => ['text' => 'text-[var(--md-sys-color-primary)]', 'fill' => 'bg-[var(--md-sys-color-primary)]'],
            ],
            'in-progress' => [
                'title' => TaskStatus::InProgress->getLabel(),
                'icon' => '⏳',
                'tabIcon' => 'pending_actions',
                'color' => 'secondary',
                'ganttBar' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                'ganttFill' => 'bg-[var(--md-sys-color-secondary)]',
                'lightGradient' => 'from-amber-500 to-orange-600',
                'darkGradient' => 'from-amber-700 to-orange-800',
                'bar' => ['text' => 'text-[var(--md-sys-color-warning)]', 'fill' => 'bg-[var(--md-sys-color-warning)]'],
            ],
            'pending' => [
                'title' => TaskStatus::Pending->getLabel(),
                'icon' => '🛑',
                'tabIcon' => 'hourglass_top',
                'color' => 'error',
                'ganttBar' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                'ganttFill' => 'bg-[var(--md-sys-color-error)]',
                'lightGradient' => 'from-red-600 to-red-700',
                'darkGradient' => 'from-red-800 to-red-900',
                'bar' => ['text' => 'text-[var(--md-sys-color-error)]', 'fill' => 'bg-[var(--md-sys-color-error)]'],
            ],
            'done' => [
                'title' => TaskStatus::Done->getLabel(),
                'icon' => '🎯',
                'tabIcon' => 'done_all',
                'color' => 'tertiary',
                'ganttBar' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                'ganttFill' => 'bg-[var(--md-sys-color-tertiary)]',
                'lightGradient' => 'from-emerald-500 to-green-600',
                'darkGradient' => 'from-emerald-700 to-green-800',
                'bar' => ['text' => 'text-[var(--tool-sapphire-color)]', 'fill' => 'bg-[var(--tool-sapphire-color)]'],
            ],
        ];
    }

    public function columnState(string $status): array
    {
        $config = $this->columnConfig();

        return $config[$status] ?? $config['todo'];
    }
}

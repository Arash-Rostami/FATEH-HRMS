<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModuleCatalog
{
    public const ALIASES = ['messaging' => 'contact', 'faqs' => 'faq', 'feeds' => 'feed', 'posts' => 'announce', 'project' => 'projects', 'reports' => 'knowledge'];

    public static function features(): array
    {
        $details = File::json(resource_path('module-features.json'));
        $catalog = [];

        foreach (config('modules') as $module) {
            $key = collect($details)->keys()->first(fn (string $key) => (self::ALIASES[$key] ?? $key) === $module['id'], $module['id']);
            $detail = $details[$key] ?? [];

            $catalog[$key] = [
                'title' => ['en' => $detail['title']['en'] ?? Str::headline($module['id']), 'fa' => trim($module['title'])],
                'standard' => $detail['standard'] ?? [['fa' => $module['content'] ?? $module['summary']]],
                'unique' => $detail['unique'] ?? [],
                'ux' => $detail['ux'] ?? [],
            ];
        }

        return $catalog + $details;
    }
}

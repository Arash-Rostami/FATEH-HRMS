<?php

namespace App\Http\Controllers;

use App\Services\ModuleCatalog;
use Illuminate\Http\JsonResponse;

class ModuleCatalogController extends Controller
{
    public function features(): JsonResponse
    {
        return $this->publicJson(ModuleCatalog::features());
    }

    public function modules(): JsonResponse
    {
        return $this->publicJson(collect(config('modules'))->map(fn (array $module) => [
            'id' => $module['id'],
            'name' => trim($module['title']),
            'summary' => $module['summary'],
        ])->values());
    }

    private function publicJson(mixed $data): JsonResponse
    {
        return response()->json($data, headers: ['Cache-Control' => 'public, max-age=300'], options: JSON_UNESCAPED_UNICODE);
    }
}

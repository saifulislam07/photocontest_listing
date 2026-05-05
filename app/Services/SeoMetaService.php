<?php

namespace App\Services;

use App\Models\SeoSetting;
use Illuminate\Support\Facades\Route;

class SeoMetaService
{
    public function forCurrentRoute(array $fallback = []): array
    {
        $setting = SeoSetting::where('route_name', Route::currentRouteName())->first();

        return [
            'title' => $setting?->meta_title ?? $fallback['title'] ?? config('app.name'),
            'description' => $setting?->meta_description ?? $fallback['description'] ?? null,
            'keywords' => $setting?->meta_keywords ?? $fallback['keywords'] ?? null,
            'canonical' => $setting?->canonical_url ?? url()->current(),
        ];
    }
}

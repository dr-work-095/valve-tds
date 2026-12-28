<?php

namespace App\Support;

use App\Models\SeoPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoManager
{
    public const CACHE_KEY = 'central.seo_pages';

    /**
     * @return Collection<string, SeoPage>
     */
    public static function all(): Collection
    {
        $cached = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::connection('central')->hasTable('seo_pages')) {
                return [];
            }

            return SeoPage::query()
                ->orderBy('path')
                ->get()
                ->map(fn (SeoPage $page): array => $page->getAttributes())
                ->values()
                ->all();
        });

        // Guard against stale serialized objects from older cache entries
        if (! is_array($cached)) {
            self::forgetCache();

            return self::all();
        }

        return SeoPage::hydrate($cached)->keyBy('page_key');
    }

    public static function forPath(string $path): ?SeoPage
    {
        $normalized = '/'.ltrim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        return self::all()->first(fn (SeoPage $page): bool => $page->path === $normalized);
    }

    public static function forKey(?string $pageKey): ?SeoPage
    {
        if (! $pageKey) {
            return null;
        }

        return self::all()->get($pageKey);
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

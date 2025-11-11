<?php

namespace App\Helpers;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class CacheKeyHelper
{
    public static function buildCacheKey(string $prefix, array $filters, ?array $allowedKeys = null, array $defaults = []): string
    {
        $normalized = $defaults;

        $filtered = $allowedKeys !== null
            ? Arr::only($filters, $allowedKeys)
            : $filters;

        $normalized = array_merge($normalized, $filtered);
        ksort($normalized);

        $key = $prefix . ':' . md5(json_encode($normalized));

        $indexKey = $prefix . ':index';
        $keys = Cache::get($indexKey, []);

        if (!in_array($key, $keys, true)) {
            $keys[] = $key;
            Cache::forever($indexKey, $keys);
        }

        return $key;
    }

    public static function pullIndex(string $prefix): array
    {
        return Cache::pull($prefix . ':index', []);
    }
}


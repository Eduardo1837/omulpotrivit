<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Entity Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix applied to all versioned entity cache keys managed by
    | App\Services\EntityCacheService.
    |
    */
    'prefix' => env('ENTITY_CACHE_PREFIX', 'entity_cache'),

    /*
    |--------------------------------------------------------------------------
    | Default TTL (Seconds)
    |--------------------------------------------------------------------------
    */
    'default_ttl' => (int) env('ENTITY_CACHE_DEFAULT_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Per-Entity TTLs (Seconds)
    |--------------------------------------------------------------------------
    */
    'ttl' => [
        'listings' => (int) env('ENTITY_CACHE_TTL_LISTINGS', 300),
        'categories' => (int) env('ENTITY_CACHE_TTL_CATEGORIES', 600),
        'promotion_plans' => (int) env('ENTITY_CACHE_TTL_PROMOTION_PLANS', 600),
        'reviews' => (int) env('ENTITY_CACHE_TTL_REVIEWS', 300),
        'users' => (int) env('ENTITY_CACHE_TTL_USERS', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cross-Entity Invalidation Dependencies
    |--------------------------------------------------------------------------
    |
    | When a key entity is mutated, all listed dependent entity namespaces are
    | invalidated automatically alongside it.
    |
    */
    'dependencies' => [
        'listings' => ['categories', 'reviews', 'users'],
        'categories' => ['listings'],
        'promotion_plans' => ['listings'],
        'reviews' => ['listings'],
        'users' => ['listings', 'reviews', 'categories', 'promotion_plans'],
    ],
];

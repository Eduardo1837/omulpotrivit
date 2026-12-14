<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EntityCacheService
{
    public const ENTITY_LISTINGS = 'listings';
    public const ENTITY_CATEGORIES = 'categories';
    public const ENTITY_PROMOTION_PLANS = 'promotion_plans';
    public const ENTITY_REVIEWS = 'reviews';
    public const ENTITY_USERS = 'users';

    public const ALL_ENTITIES = [
        self::ENTITY_LISTINGS,
        self::ENTITY_CATEGORIES,
        self::ENTITY_PROMOTION_PLANS,
        self::ENTITY_REVIEWS,
        self::ENTITY_USERS,
    ];

    /**
     * Retrieve a value from the versioned cache for an entity, or compute and store it.
     */
    public function remember(string $entity, string $subKey, callable $callback, ?int $ttl = null): mixed
    {
        $key = $this->buildKey($entity, $subKey);
        $seconds = $ttl ?? $this->getTtl($entity);

        return Cache::remember($key, $seconds, $callback);
    }

    /**
     * Check whether the current versioned key exists in cache for an entity.
     */
    public function has(string $entity, string $subKey): bool
    {
        return Cache::has($this->buildKey($entity, $subKey));
    }

    /**
     * Build the full versioned cache key for an entity and sub-key.
     */
    public function buildKey(string $entity, string $subKey): string
    {
        $prefix = (string) config('entity_cache.prefix', 'entity_cache');
        $version = $this->getVersion($entity);

        return "{$prefix}:{$entity}:v{$version}:{$subKey}";
    }

    /**
     * Get the current integer version for an entity namespace.
     */
    public function getVersion(string $entity): int
    {
        $versionKey = $this->versionKey($entity);
        Cache::add($versionKey, 1);
        $version = Cache::get($versionKey);

        if (!is_int($version) && !(is_numeric($version) && (int) $version >= 1)) {
            $version = 1;
            Cache::forever($versionKey, $version);
        }

        return (int) $version;
    }

    /**
     * Get the configured TTL (in seconds) for an entity namespace.
     */
    public function getTtl(string $entity): int
    {
        $default = (int) config('entity_cache.default_ttl', 300);

        return (int) config("entity_cache.ttl.{$entity}", $default);
    }

    /**
     * Invalidate an entity namespace and all dependent entity namespaces by bumping their versions.
     *
     * @return array<int, string> List of invalidated entity namespaces.
     */
    public function invalidate(string $entity, array $context = []): array
    {
        $allDependencies = config('entity_cache.dependencies', []);
        $targets = [];
        $queue = [$entity];

        while (!empty($queue)) {
            $current = array_shift($queue);
            if (in_array($current, $targets, true)) {
                continue;
            }
            $targets[] = $current;

            $deps = $allDependencies[$current] ?? [];
            if (is_array($deps)) {
                foreach ($deps as $dep) {
                    if (!in_array($dep, $targets, true)) {
                        $queue[] = $dep;
                    }
                }
            }
        }

        $newVersions = [];
        foreach ($targets as $target) {
            $newVersions[$target] = $this->bumpVersion($target);
        }

        Log::info('Entity cache invalidated', [
            'entity' => $entity,
            'invalidated_entities' => $targets,
            'versions' => $newVersions,
            'context' => $context,
        ]);

        return $targets;
    }

    /**
     * Invalidate all registered entity namespaces.
     *
     * @return array<int, string>
     */
    public function invalidateAll(array $context = []): array
    {
        $newVersions = [];
        foreach (self::ALL_ENTITIES as $entity) {
            $newVersions[$entity] = $this->bumpVersion($entity);
        }

        Log::info('All entity caches invalidated', [
            'invalidated_entities' => self::ALL_ENTITIES,
            'versions' => $newVersions,
            'context' => $context,
        ]);

        return self::ALL_ENTITIES;
    }

    /**
     * Increment and persist the version number for an entity namespace.
     */
    protected function bumpVersion(string $entity): int
    {
        $versionKey = $this->versionKey($entity);
        Cache::add($versionKey, 1);
        $nextVersion = Cache::increment($versionKey);

        if (!is_int($nextVersion) && !is_numeric($nextVersion)) {
            $nextVersion = $this->getVersion($entity) + 1;
            Cache::forever($versionKey, $nextVersion);
        }

        return (int) $nextVersion;
    }

    /**
     * Build the cache key storing the version counter for an entity namespace.
     */
    protected function versionKey(string $entity): string
    {
        $prefix = (string) config('entity_cache.prefix', 'entity_cache');

        return "{$prefix}:v:{$entity}";
    }
}

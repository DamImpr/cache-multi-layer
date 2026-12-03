<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Interface\Cacheable;
use Override;

/**
 * cache manager in dry run mode, where the entire cache system is bypassed.
 *
 * Caches can still be appended (with the same duplicate check of {@see CacheManagerImpl}), but they are never used.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class CacheManagerImplDryMode extends CacheManager
{
    /** @var array<int,true> cache systems already appended, indexed by enumeration value */
    private array $appendedCaches = [];

    #[Override]
    protected function __construct(?CacheConfiguration $cacheConfiguration = null)
    {
        foreach ($cacheConfiguration?->getConfiguration() ?? [] as $cache) {
            $this->appendCache($cache);
        }
    }

    #[Override]
    public function appendCache(Cache $cache): bool
    {
        $enumValue = $cache->getEnum()->value;
        if (\array_key_exists($enumValue, $this->appendedCaches)) {
            return false;
        }

        $this->appendedCaches[$enumValue] = true;

        return true;
    }

    #[Override]
    public function clear(string $key): bool
    {
        return true;
    }

    #[Override]
    public function clearAllCache(): bool
    {
        return true;
    }

    /**
     * @return array<string,int|false>
     */
    #[Override]
    public function decrement(string $key, ?int $ttl = null): array
    {
        return [];
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        return null;
    }

    /**
     * @return array<string,int|null>
     */
    #[Override]
    public function getRemainingTTL(string $key): array
    {
        return [];
    }

    /**
     * @return array<string,int|false>
     */
    #[Override]
    public function increment(string $key, ?int $ttl = null): array
    {
        return [];
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        return true;
    }
}

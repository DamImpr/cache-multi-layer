<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Interface\Cacheable;
use Override;

/**
 * Basic CacheManager implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class CacheManagerImpl extends CacheManager
{
    /** @var list<Cache> */
    private array $caches;

    #[Override]
    protected function __construct(?CacheConfiguration $cacheConfiguration = null)
    {
        $this->caches = $cacheConfiguration?->getConfiguration() ?? [];
    }

    #[Override]
    public function appendCache(Cache $cache): bool
    {
        foreach ($this->caches as $current) {
            if ($cache->getEnum() === $current->getEnum()) {
                return false;
            }
        }

        $this->caches[] = $cache;

        return true;
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        if ([] === $this->caches) {
            return false;
        }

        $result = true;
        foreach ($this->caches as $cache) {
            // every level is written, even after a failure
            $result = $cache->set($key, $val, $ttl) && $result;
        }

        return $result;
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        foreach ($this->caches as $level => $cache) {
            $data = $cache->get($key);
            if (null !== $data) {
                $this->updateHigherLevels($key, $data, $cache->getRemainingTTL($key), $level);

                return $data;
            }
        }

        return null;
    }

    #[Override]
    public function clear(string $key): bool
    {
        $countDeleted = 0;
        foreach ($this->caches as $cache) {
            $countDeleted += (int) $cache->clear($key);
        }

        return $countDeleted === \count($this->caches);
    }

    #[Override]
    public function clearAllCache(): bool
    {
        $countDeleted = 0;
        foreach ($this->caches as $cache) {
            $countDeleted += (int) $cache->clearAllCache();
        }

        return $countDeleted === \count($this->caches);
    }

    /**
     * @return array<string,int|false>
     */
    #[Override]
    public function increment(string $key, ?int $ttl = null): array
    {
        $res = [];
        foreach ($this->caches as $cache) {
            $res[$cache->getEnum()->name] = $cache->increment($key, $ttl);
        }

        return $res;
    }

    /**
     * @return array<string,int|null>
     */
    #[Override]
    public function getRemainingTTL(string $key): array
    {
        $res = [];
        foreach ($this->caches as $cache) {
            $res[$cache->getEnum()->name] = $cache->getRemainingTTL($key);
        }

        return $res;
    }

    /**
     * @return array<string,int|false>
     */
    #[Override]
    public function decrement(string $key, ?int $ttl = null): array
    {
        $res = [];
        foreach ($this->caches as $cache) {
            $res[$cache->getEnum()->name] = $cache->decrement($key, $ttl);
        }

        return $res;
    }

    /**
     * Writes the data found at a given level into all the higher levels (those that missed it),
     * from the nearest to the highest, never exceeding the remaining ttl of the level that returned it.
     *
     * @param int|float|string|Cacheable|array<mixed> $data
     */
    private function updateHigherLevels(string $key, int|float|string|Cacheable|array $data, ?int $ttlRemaining, int $foundLevel): void
    {
        if (null !== $ttlRemaining && $ttlRemaining <= 0) {
            $ttlRemaining = null;
        }

        foreach (array_reverse(\array_slice($this->caches, 0, $foundLevel)) as $cache) {
            $ttl = null !== $ttlRemaining ? min($cache->getTtl(), $ttlRemaining) : null;
            $cache->set($key, $data, $ttl);
        }
    }
}

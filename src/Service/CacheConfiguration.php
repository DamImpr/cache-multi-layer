<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheMissingConfigurationException;
use InvalidArgumentException;

/**
 * Class representing the configuration of cache levels, which is
 * then used by CacheManager to manage data across the various levels.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class CacheConfiguration
{
    /**
     * Cache configuration.
     * Priority is based on the position of the object in the array, where position 0 is the highest priority.
     *
     * @var list<Cache>
     */
    private array $configuration = [];

    /**
     * Array used to track caches that have already been set and check that there are no different levels of the same cache.
     *
     * @var array<int,true>
     */
    private array $cachesAlreadyBeenSet = [];

    /**
     * Method that sets the next cache level.
     *
     * @param CacheEnum           $cacheEnum     the enumeration used to indicate the cache system, via the enumeration stored in the CacheEnum class
     * @param int                 $ttl           Time to live expressed in seconds
     * @param array<string,mixed> $configuration Parameters required for connecting a specific cache system
     *
     * @see CacheEnum
     *
     * @throws InvalidArgumentException           If the value of ttl is not a positive number
     * @throws CacheMissingConfigurationException If the cache system requires configurations that have not been passed
     *
     * @return bool true on success, false if the cache system has already been set
     */
    public function appendCacheLevel(CacheEnum $cacheEnum, int $ttl, array $configuration = []): bool
    {
        if (\array_key_exists($cacheEnum->value, $this->cachesAlreadyBeenSet)) {
            return false;
        }

        $this->configuration[] = Cache::factory($cacheEnum, $ttl, $configuration);
        $this->cachesAlreadyBeenSet[$cacheEnum->value] = true;

        return true;
    }

    /**
     * returns the cache configuration, where starting from zero you have the first level and moving to the cells of the array on the right you have the subsequent levels.
     *
     * @return list<Cache> configuration
     */
    public function getConfiguration(): array
    {
        return $this->configuration;
    }
}

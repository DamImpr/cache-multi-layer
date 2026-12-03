<?php

declare(strict_types=1);

namespace CacheMultiLayer\Enum;

/**
 * @author Damiano Improta <code@damianoimprota.it>
 */
enum CacheEnum: int
{
    case APCU = 1;
    case REDIS = 2;
    case MEMCACHED = 3;
    case PREDIS = 4;
    /** @deprecated use CacheEnum::MEMCACHED: the memcache extension has been replaced by memcached */
    public const self MEMCACHE = self::MEMCACHED;
}

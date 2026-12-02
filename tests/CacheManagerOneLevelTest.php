<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\ApcuCache;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;
use CacheMultiLayer\Service\CacheManagerImpl;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * manager one level cache unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(CacheManager::class)]
#[CoversClass(CacheManagerImpl::class)]
#[CoversClass(CacheConfiguration::class)]
#[UsesClass(Cache::class)]
#[UsesClass(ApcuCache::class)]
final class CacheManagerOneLevelTest extends AbstractCacheManager
{
    #[Override]
    protected function createCacheManager(): CacheManager
    {
        $cacheConfiguration = new CacheConfiguration();
        $cacheConfiguration->appendCacheLevel(CacheEnum::APCU, 60);

        return CacheManager::factory($cacheConfiguration);
    }
}

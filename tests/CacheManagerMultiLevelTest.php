<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\ApcuCache;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;
use CacheMultiLayer\Service\CacheManagerImpl;
use CacheMultiLayer\Service\RedisCache;
use CacheMultiLayer\Service\TypeCoercion;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * manager multi levels cache unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(CacheManager::class)]
#[CoversClass(CacheManagerImpl::class)]
#[CoversClass(CacheConfiguration::class)]
#[UsesClass(Cache::class)]
#[UsesClass(ApcuCache::class)]
#[UsesClass(RedisCache::class)]
#[UsesClass(TypeCoercion::class)]
final class CacheManagerMultiLevelTest extends AbstractCacheManager
{
    #[Override]
    public static function tearDownAfterClass(): void
    {
        CacheManager::factory(self::getConfig())->clearAllCache();
        parent::tearDownAfterClass();
    }

    public function testUpdateHighestLevels(): void
    {
        $key = 'test_update_highest';
        $val = 10;
        $apcuCache = Cache::factory(CacheEnum::APCU, 3);
        $redisCache = Cache::factory(CacheEnum::REDIS, 65, ['server_address' => 'redis-server', 'port' => 6379]);
        $cacheManager = CacheManager::factory();
        $cacheManager->appendCache($apcuCache);
        $cacheManager->appendCache($redisCache);
        $cacheManager->set($key, $val);
        sleep(7);
        self::assertNull($apcuCache->get($key));
        $actual = $cacheManager->get($key);
        self::assertSame($val, $actual);
        self::assertSame($val, $apcuCache->get($key));
    }

    #[Override]
    protected function createCacheManager(): CacheManager
    {
        return CacheManager::factory(self::getConfig());
    }

    private static function getConfig(): CacheConfiguration
    {
        $cacheConfiguration = new CacheConfiguration();
        $cacheConfiguration->appendCacheLevel(CacheEnum::APCU, 10);
        $cacheConfiguration->appendCacheLevel(CacheEnum::REDIS, 65, ['server_address' => 'redis-server']);

        return $cacheConfiguration;
    }
}

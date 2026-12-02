<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheMissingConfigurationException;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\RedisCache;
use CacheMultiLayer\Service\TypeCoercion;
use Exception;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Redis;

/**
 * REDIS unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(RedisCache::class)]
#[CoversClass(Cache::class)]
#[CoversClass(TypeCoercion::class)]
final class RedisCacheTest extends AbstractCache
{
    public function testMissingServer(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::REDIS, 60, ['port' => 6379]);
    }

    public function testConnectionNotFound(): void
    {
        $this->expectException(Exception::class);
        Cache::factory(CacheEnum::REDIS, 60, ['server_address' => 'ip-no-server'])->isConnected();
    }

    public function testConnectionPersistent(): void
    {
        self::assertTrue(Cache::factory(CacheEnum::REDIS, 60, ['server_address' => 'redis-server', 'persistent' => true])->isConnected());
    }

    public function testInstance(): void
    {
        $redis = new Redis();
        $redis->connect('redis-server', 6379);

        $cache = Cache::factory(CacheEnum::REDIS, 60, ['instance' => $redis]);
        self::assertTrue($cache->isConnected());
    }

    public function testMissingInstance(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::REDIS, 60, ['instance' => 5]);
    }

    #[Override]
    protected static function expectedEnum(): CacheEnum
    {
        return CacheEnum::REDIS;
    }

    #[Override]
    protected static function connectionConfiguration(): array
    {
        return ['server_address' => 'redis-server'];
    }

    #[Override]
    protected static function keyPrefix(): string
    {
        return '';
    }
}

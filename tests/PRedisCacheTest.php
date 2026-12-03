<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheMissingConfigurationException;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\PRedisCache;
use CacheMultiLayer\Service\TypeCoercion;
use Exception;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Predis\Client;

/**
 * PREDIS unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(PRedisCache::class)]
#[CoversClass(Cache::class)]
#[CoversClass(TypeCoercion::class)]
final class PRedisCacheTest extends AbstractCache
{
    public function testMissingServer(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::PREDIS, 60, ['port' => 6379]);
    }

    public function testConnectionNotFound(): void
    {
        $this->expectException(Exception::class);
        Cache::factory(CacheEnum::PREDIS, 60, ['server_address' => 'ip-no-server'])->isConnected();
    }

    public function testConnectionPersistent(): void
    {
        self::assertTrue(Cache::factory(CacheEnum::PREDIS, 60, ['server_address' => 'redis-server', 'persistent' => true])->isConnected());
    }

    public function testInstance(): void
    {
        $client = new Client(['host' => 'redis-server', 'port' => 6379]);
        $cache = Cache::factory(CacheEnum::PREDIS, 60, ['instance' => $client]);
        self::assertTrue($cache->isConnected());
    }

    public function testMissingInstance(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::PREDIS, 60, ['instance' => 5]);
    }

    #[Override]
    protected static function expectedEnum(): CacheEnum
    {
        return CacheEnum::PREDIS;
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

<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheConnectionException;
use CacheMultiLayer\Exception\CacheMissingConfigurationException;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\MemcachedCache;
use CacheMultiLayer\Service\TypeCoercion;
use Memcached;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * MEMCACHED unit test class implementation.
 *
 * @author Stefano Perrini <perrini.stefano@gmail.com> aka La Matrigna
 */
#[CoversClass(MemcachedCache::class)]
#[CoversClass(Cache::class)]
#[CoversClass(TypeCoercion::class)]
final class MemcachedCacheTest extends AbstractCache
{
    private const string SERVER = 'memcached-server';

    public function testMissingServer(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::MEMCACHED, 60, ['port' => 11211]);
    }

    public function testConnectionNotFound(): void
    {
        $this->expectException(CacheConnectionException::class);
        Cache::factory(CacheEnum::MEMCACHED, 60, ['server_address' => 'ip-no-server']);
    }

    public function testConnectionPersistent(): void
    {
        $configuration = ['server_address' => self::SERVER, 'persistent' => true, 'connection_id' => 'test_persistent'];
        self::assertTrue(Cache::factory(CacheEnum::MEMCACHED, 60, $configuration)->isConnected());
        // a second client with the same persistent id reuses the connection without adding the server again
        self::assertTrue(Cache::factory(CacheEnum::MEMCACHED, 60, $configuration)->isConnected());
        self::assertCount(1, (new Memcached('test_persistent'))->getServerList());
    }

    public function testInstance(): void
    {
        $memcached = new Memcached();
        $memcached->addServer(self::SERVER, 11211);
        $memcached->setOption(Memcached::OPT_COMPRESSION, value: false);

        $cache = Cache::factory(CacheEnum::MEMCACHED, 60, ['instance' => $memcached]);

        self::assertTrue($cache->isConnected());
        // without the "compress" key the client passed by the caller is left untouched
        self::assertFalse($memcached->getOption(Memcached::OPT_COMPRESSION));
    }

    public function testInstanceWithCompression(): void
    {
        $memcached = new Memcached();
        $memcached->addServer(self::SERVER, 11211);
        $memcached->setOption(Memcached::OPT_COMPRESSION, value: false);

        Cache::factory(CacheEnum::MEMCACHED, 60, ['instance' => $memcached, 'compress' => true]);

        self::assertTrue($memcached->getOption(Memcached::OPT_COMPRESSION));
    }

    public function testMissingInstance(): void
    {
        $this->expectException(CacheMissingConfigurationException::class);
        Cache::factory(CacheEnum::MEMCACHED, 60, ['instance' => 5]);
    }

    public function testInstanceNotConnected(): void
    {
        $memcached = new Memcached();
        $memcached->addServer('ip-no-server', 11211);

        self::assertFalse(Cache::factory(CacheEnum::MEMCACHED, 60, ['instance' => $memcached])->isConnected());
    }

    public function testCompression(): void
    {
        $cache = Cache::factory(CacheEnum::MEMCACHED, 60, ['key_prefix' => 'compressed_', 'server_address' => self::SERVER, 'compress' => 1]);
        $key = 'test_compression';
        $val = str_repeat('compressible ', 500);
        self::assertTrue($cache->set($key, $val));
        self::assertSame($val, $cache->get($key));
    }

    public function testDeprecatedEnumAlias(): void
    {
        // the deprecated alias is resolved at runtime, as old client code would do
        self::assertSame(CacheEnum::MEMCACHED, \constant(CacheEnum::class . '::MEMCACHE'));
        self::assertSame(CacheEnum::MEMCACHED, CacheEnum::from(3));
    }

    public function testIncrementKeepsRemainingTtl(): void
    {
        $key = 'test_increment_ttl';
        $this->getCache()->set($key, 5, 30);
        self::assertSame(6, $this->getCache()->increment($key));
        $ttl = $this->getCache()->getRemainingTTL($key);
        self::assertNotNull($ttl);
        self::assertGreaterThan(25, $ttl);
        self::assertLessThanOrEqual(30, $ttl);
    }

    #[Override]
    protected static function expectedEnum(): CacheEnum
    {
        return CacheEnum::MEMCACHED;
    }

    #[Override]
    protected static function connectionConfiguration(): array
    {
        return ['server_address' => self::SERVER];
    }

    #[Override]
    protected static function keyPrefix(): string
    {
        return '';
    }
}

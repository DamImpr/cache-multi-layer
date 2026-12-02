<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\ApcuCache;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;
use CacheMultiLayer\Service\CacheManagerImpl;
use CacheMultiLayer\Service\CacheManagerImplDryMode;
use CacheMultiLayer\Service\RedisCache;
use CacheMultiLayer\Service\TypeCoercion;
use CacheMultiLayer\Tests\Entity\Foo;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * dry run manager unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(CacheManagerImplDryMode::class)]
#[CoversClass(CacheManager::class)]
#[UsesClass(CacheManagerImpl::class)]
#[UsesClass(CacheConfiguration::class)]
#[UsesClass(Cache::class)]
#[UsesClass(ApcuCache::class)]
#[UsesClass(RedisCache::class)]
#[UsesClass(TypeCoercion::class)]
final class CacheManagerDryRunTest extends AbstractCacheManager
{
    #[Override]
    public static function tearDownAfterClass(): void
    {
        CacheManager::factory(self::getConfig())->clearAllCache();
        parent::tearDownAfterClass();
    }

    #[Override]
    public function testInteger(): void
    {
        $this->assertSetIsBypassed('test_integer', 8);
    }

    #[Override]
    public function testFloat(): void
    {
        $this->assertSetIsBypassed('test_float', 8.3);
    }

    #[Override]
    public function testString(): void
    {
        $this->assertSetIsBypassed('test_string', 'foobar');
    }

    #[Override]
    public function testArray(): void
    {
        $this->assertSetIsBypassed('test_array', [1, 2, 3]);
    }

    #[Override]
    public function testClass(): void
    {
        $this->assertSetIsBypassed('test_class', new Foo());
    }

    #[Override]
    public function testExpireTtl(): void
    {
        $res = $this->getCacheManager()->set('test_integer', 8, 2);
        self::assertTrue($res);
        self::assertNull($this->getCacheManager()->get('test_integer'));
    }

    #[Override]
    public function testIncrDecr(): void
    {
        $key = 'test_incr';
        self::assertSame([], $this->getCacheManager()->increment($key));
        self::assertSame([], $this->getCacheManager()->decrement($key));
    }

    #[Override]
    public function testClear(): void
    {
        $key = 'test_clear';
        self::assertTrue($this->getCacheManager()->set($key, 1));
        self::assertTrue($this->getCacheManager()->clear($key));
        self::assertNull($this->getCacheManager()->get($key));
    }

    #[Override]
    public function testClearAllCache(): void
    {
        $key = 'test_clear';
        $key2 = 'test_clear2';
        self::assertTrue($this->getCacheManager()->set($key, 1));
        self::assertTrue($this->getCacheManager()->set($key2, 1));
        self::assertTrue($this->getCacheManager()->clearAllCache());
        self::assertNull($this->getCacheManager()->get($key));
        self::assertNull($this->getCacheManager()->get($key2));
    }

    #[Override]
    public function testArrayDepth(): void
    {
        $this->assertSetIsBypassed('test_array_depth', [1, 2, 3, null, [1, 2, 3, null, [1, 2, 3, null]]]);
    }

    #[Override]
    public function testEmptyIncrement(): void
    {
        self::assertSame([], $this->getCacheManager()->increment('test_empty_increment'));
    }

    #[Override]
    public function testEmptyDecrement(): void
    {
        self::assertSame([], $this->getCacheManager()->decrement('test_empty_decrement'));
    }

    #[Override]
    public function testFailStringIncrement(): void
    {
        $key = 'test_fail_increment';
        $this->getCacheManager()->set($key, 'foo');
        self::assertSame([], $this->getCacheManager()->increment($key));
    }

    #[Override]
    public function testFailStringDecrement(): void
    {
        $key = 'test_fail_decrement';
        $this->getCacheManager()->set($key, 'foo');
        self::assertSame([], $this->getCacheManager()->decrement($key));
    }

    #[Override]
    public function testRemainingTTL(): void
    {
        $key = 'test_remaining_ttl';
        self::assertTrue($this->getCacheManager()->set($key, 1));
        sleep(2);
        self::assertSame([], $this->getCacheManager()->getRemainingTTL($key));
    }

    public function testDryModeDuplicateCache(): void
    {
        $cacheManager = CacheManager::factory(dryMode: true);
        self::assertTrue($cacheManager->appendCache(Cache::factory(CacheEnum::APCU, 10)));
        self::assertFalse($cacheManager->appendCache(Cache::factory(CacheEnum::APCU, 10)));
    }

    public function testDryModeDuplicateOfConfiguredCache(): void
    {
        self::assertFalse($this->getCacheManager()->appendCache(Cache::factory(CacheEnum::APCU, 10)));
        self::assertTrue($this->getCacheManager()->appendCache(Cache::factory(CacheEnum::PREDIS, 10, ['server_address' => 'redis-server'])));
    }

    #[Override]
    protected function createCacheManager(): CacheManager
    {
        return CacheManager::factory(self::getConfig(), dryMode: true);
    }

    /**
     * @param int|float|string|Foo|array<mixed> $value
     */
    private function assertSetIsBypassed(string $key, int|float|string|Foo|array $value): void
    {
        self::assertTrue($this->getCacheManager()->set($key, $value));
        self::assertNull($this->getCacheManager()->get($key));
    }

    private static function getConfig(): CacheConfiguration
    {
        $cacheConfiguration = new CacheConfiguration();
        $cacheConfiguration->appendCacheLevel(CacheEnum::APCU, 10);
        $cacheConfiguration->appendCacheLevel(CacheEnum::REDIS, 65, ['server_address' => 'redis-server', 'port' => 6379]);

        return $cacheConfiguration;
    }
}

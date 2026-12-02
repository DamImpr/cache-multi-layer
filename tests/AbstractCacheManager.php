<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;
use CacheMultiLayer\Tests\Entity\Foo;
use Override;
use PHPUnit\Framework\TestCase;

/**
 * Abstract class for unit testing a cache manager containing the tests that every class implementing a cache manager must undergo.
 * For each cache manager implemented, a specific class will be created that extends this one.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
abstract class AbstractCacheManager extends TestCase
{
    private CacheManager $cacheManager;

    private Foo $foo;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->foo = (new Foo())
            ->setX(1)
            ->setY('bar')
            ->setZ([1, 2, 3, 'pino'])
            ->setFoo(
                (new Foo())
                    ->setX(3)
                    ->setY('bar3')
                    ->setZ([3, null])
                    ->setFoo(foo: null),
            )
        ;
        $this->cacheManager = $this->createCacheManager();
    }

    public function testInteger(): void
    {
        $x = 8;
        $key = 'test_integer';
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertSame($x, $val);
    }

    public function testFloat(): void
    {
        $x = 8.3;
        $key = 'test_float';
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertSame($x, $val);
    }

    public function testString(): void
    {
        $x = 'foobar';
        $key = 'test_string';
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertSame($x, $val);
    }

    public function testArray(): void
    {
        $x = [1, 2, 3];
        $key = 'test_array';
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertSame($x, $val);
    }

    public function testClass(): void
    {
        $key = 'test_class';
        $res = $this->cacheManager->set($key, $this->foo);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertTrue($this->foo->equals($val));
    }

    public function testExpireTtl(): void
    {
        $x = 8;
        $key = 'test_integer';
        $res = $this->cacheManager->set($key, $x, 2);
        self::assertTrue($res);
        sleep(5);
        $val = $this->cacheManager->get($key);
        self::assertNull($val);
    }

    public function testIncrDecr(): void
    {
        $key = 'test_incr';
        $this->assertAllLevelsSame(1, $this->cacheManager->increment($key));
        $this->assertAllLevelsSame(2, $this->cacheManager->increment($key));
        $this->assertAllLevelsSame(3, $this->cacheManager->increment($key));
        $this->assertAllLevelsSame(2, $this->cacheManager->decrement($key));
        $this->assertAllLevelsSame(1, $this->cacheManager->decrement($key));
    }

    public function testClear(): void
    {
        $key = 'test_clear';
        $x = 1;
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $resClear = $this->cacheManager->clear($key);
        self::assertTrue($resClear);
        $val = $this->cacheManager->get($key);
        self::assertNull($val);
    }

    public function testClearAllCache(): void
    {
        $key = 'test_clear';
        $key2 = 'test_clear2';
        $x = 1;
        $res = $this->cacheManager->set($key, $x);
        $res2 = $this->cacheManager->set($key2, $x);
        self::assertTrue($res);
        self::assertTrue($res2);
        $resClear = $this->cacheManager->clearAllCache();
        self::assertTrue($resClear);
        $val = $this->cacheManager->get($key);
        self::assertNull($val);
        $val2 = $this->cacheManager->get($key2);
        self::assertNull($val2);
    }

    public function testEmptyCache(): void
    {
        $res = CacheManager::factory()->set('foo', 'bar');
        self::assertFalse($res);
    }

    public function testDuplicateCache(): void
    {
        $cc = CacheManager::factory();
        $appendTrue = $cc->appendCache(Cache::factory(CacheEnum::APCU, 10));
        $appendFalse = $cc->appendCache(Cache::factory(CacheEnum::APCU, 10));
        self::assertTrue($appendTrue);
        self::assertFalse($appendFalse);
    }

    public function testDuplicateConfig(): void
    {
        $cc = new CacheConfiguration();
        $appendTrue = $cc->appendCacheLevel(CacheEnum::APCU, 10);
        $appendFalse = $cc->appendCacheLevel(CacheEnum::APCU, 10);
        self::assertTrue($appendTrue);
        self::assertFalse($appendFalse);
        self::assertCount(1, $cc->getConfiguration());
    }

    public function testArrayDepth(): void
    {
        $x = [1, 2, 3, null, [
            1, 2, 3, null, [
                1, 2, 3, null,
            ],
        ],
        ];
        $key = 'test_array_depth_manager';
        $res = $this->cacheManager->set($key, $x);
        self::assertTrue($res);
        $val = $this->cacheManager->get($key);
        self::assertSame($x, $val);
    }

    public function testEmptyIncrement(): void
    {
        $this->assertAllLevelsSame(1, $this->cacheManager->increment('test_empty_increment_manager'));
    }

    public function testEmptyDecrement(): void
    {
        $this->assertAllLevelsSame(-1, $this->cacheManager->decrement('test_empty_decrement_manager'));
    }

    public function testFailStringIncrement(): void
    {
        $key = 'test_fail_increment_manager';
        $this->cacheManager->set($key, 'foo');
        $this->assertAllLevelsSame(expected: false, resultSet: $this->cacheManager->increment($key));
    }

    public function testFailStringDecrement(): void
    {
        $key = 'test_fail_decrement_manager';
        $this->cacheManager->set($key, 'foo');
        $this->assertAllLevelsSame(expected: false, resultSet: $this->cacheManager->decrement($key));
    }

    public function testRemainingTTL(): void
    {
        $key = 'test_remaining_ttl_manager';
        $res = $this->cacheManager->set($key, 1, 10);
        self::assertTrue($res);
        sleep(2);
        $resultSet = $this->cacheManager->getRemainingTTL($key);
        self::assertNotSame([], $resultSet);
        foreach ($resultSet as $cacheKey => $actual) {
            self::assertNotNull($actual, 'cache current ' . $cacheKey);
            self::assertLessThan(60, $actual, 'cache current ' . $cacheKey);
        }
    }

    abstract protected function createCacheManager(): CacheManager;

    final protected function getCacheManager(): CacheManager
    {
        return $this->cacheManager;
    }

    /**
     * @param array<string,int|false> $resultSet
     */
    private function assertAllLevelsSame(int|false $expected, array $resultSet): void
    {
        self::assertNotSame([], $resultSet);
        foreach ($resultSet as $cacheKey => $actual) {
            self::assertSame($expected, $actual, 'cache current ' . $cacheKey);
        }
    }
}

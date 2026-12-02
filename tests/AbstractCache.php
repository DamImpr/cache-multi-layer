<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Tests\Entity\Foo;
use ErrorException;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\TestCase;

/**
 * Abstract class for unit testing a cache containing the tests that every class implementing a cache must undergo.
 * For each cache implemented, a specific class will be created that extends this one.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
abstract class AbstractCache extends TestCase
{
    private Cache $cache;

    private Foo $foo;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
            // error was suppressed with the @-operator
            if (0 === error_reporting()) {
                return false;
            }

            if (\E_USER_WARNING === $errno) {
                return true;
            }

            throw new ErrorException($errstr . ' -> ' . $errfile . ':' . $errline, 0, $errno, $errfile, $errline);
        });
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        restore_error_handler();
        self::createCache()->clearAllCache();
        parent::tearDownAfterClass();
    }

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
        $this->cache = self::createCache();
    }

    public function testInteger(): void
    {
        $x = 8;
        $key = 'test_integer';
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertSame($x, $val);
    }

    public function testFloat(): void
    {
        $x = 8.3;
        $key = 'test_float';
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertSame($x, $val);
    }

    public function testString(): void
    {
        $x = 'foobar';
        $key = 'test_string';
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertSame($x, $val);
    }

    public function testArray(): void
    {
        $x = [1, 2, 3, null];
        $key = 'test_array';
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertSame($x, $val);
    }

    public function testArrayDepth(): void
    {
        $x = [1, 2, 3, null, [
            1, 2, 3, null, [
                1, 2, 3, null,
            ],
        ],
        ];
        $key = 'test_array_depth';
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertSame($x, $val);
    }

    public function testClass(): void
    {
        $key = 'test_class';
        $res = $this->cache->set($key, $this->foo);
        self::assertTrue($res);
        $val = $this->cache->get($key);
        self::assertTrue($this->foo->equals($val));
    }

    public function testExpireTtl(): void
    {
        $x = 8;
        $key = 'test_integer';
        $res = $this->cache->set($key, $x, 2);
        self::assertTrue($res);
        sleep(5);
        $val = $this->cache->get($key);
        self::assertNull($val);
    }

    public function testIncrDecr(): void
    {
        $key = 'test_incr';
        self::assertSame(1, $this->cache->increment($key));
        self::assertSame(2, $this->cache->increment($key));
        self::assertSame(3, $this->cache->increment($key));
        self::assertSame(2, $this->cache->decrement($key));
        self::assertSame(1, $this->cache->decrement($key));
    }

    public function testClear(): void
    {
        $key = 'test_clear';
        $x = 1;
        $res = $this->cache->set($key, $x);
        self::assertTrue($res);
        $resClear = $this->cache->clear($key);
        self::assertTrue($resClear);
        $val = $this->cache->get($key);
        self::assertNull($val);
    }

    public function testClearAllCache(): void
    {
        $key = 'test_clear';
        $key2 = 'test_clear2';
        $x = 1;
        $res = $this->cache->set($key, $x);
        $res2 = $this->cache->set($key2, $x);
        self::assertTrue($res);
        self::assertTrue($res2);
        $resClear = $this->cache->clearAllCache();
        self::assertTrue($resClear);
        $val = $this->cache->get($key);
        self::assertNull($val);
        $val2 = $this->cache->get($key2);
        self::assertNull($val2);
    }

    public function testEmptyIncrement(): void
    {
        self::assertSame(1, $this->cache->increment('test_empty_increment'));
    }

    public function testEmptyDecrement(): void
    {
        self::assertSame(-1, $this->cache->decrement('test_empty_decrement'));
    }

    public function testFailStringIncrement(): void
    {
        $key = 'test_fail_increment';
        $this->cache->set($key, 'foo');
        self::assertFalse($this->cache->increment($key));
    }

    public function testFailStringDecrement(): void
    {
        $key = 'test_fail_decrement';
        $this->cache->set($key, 'foo');
        self::assertFalse($this->cache->decrement($key));
    }

    public function testRemainingTTL(): void
    {
        $key = 'test_remaining_ttl';
        $res = $this->cache->set($key, 1, 10);
        self::assertTrue($res);
        sleep(2);
        $ttlActual = $this->cache->getRemainingTTL($key);
        self::assertNotNull($ttlActual);
        self::assertLessThan(60, $ttlActual);
    }

    public function testIsConnected(): void
    {
        self::assertTrue($this->cache->isConnected());
    }

    public function testEnum(): void
    {
        self::assertSame(static::expectedEnum(), $this->cache->getEnum());
    }

    public function testNegativeTTL(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Cache::factory(static::expectedEnum(), -1, static::connectionConfiguration());
    }

    public function testPrefix(): void
    {
        $val = 10; // maradona
        $key = 'test_prefix';
        $cacheSamePrefix = Cache::factory(static::expectedEnum(), 60, ['key_prefix' => static::keyPrefix()] + static::connectionConfiguration());
        $cacheOtherPrefix = Cache::factory(static::expectedEnum(), 10, ['key_prefix' => 'other_'] + static::connectionConfiguration());
        $this->cache->set($key, $val);
        self::assertSame($val, $cacheSamePrefix->get($key));
        self::assertNull($cacheOtherPrefix->get($key));
    }

    public function testPrefixTTL(): void
    {
        $val = 10; // maradona
        $key = 'test_prefix';
        $cacheSamePrefix = Cache::factory(static::expectedEnum(), 60, ['key_prefix' => static::keyPrefix()] + static::connectionConfiguration());
        $cacheOtherPrefix = Cache::factory(static::expectedEnum(), 10, ['key_prefix' => 'other_'] + static::connectionConfiguration());
        $this->cache->set($key, $val);
        self::assertIsInt($cacheSamePrefix->getRemainingTTL($key));
        self::assertNull($cacheOtherPrefix->getRemainingTTL($key));
    }

    abstract protected static function expectedEnum(): CacheEnum;

    /**
     * Configuration needed to reach the cache server, without key prefix.
     *
     * @return array<string,mixed>
     */
    abstract protected static function connectionConfiguration(): array;

    /**
     * Key prefix of the cache under test.
     */
    abstract protected static function keyPrefix(): string;

    final protected static function createCache(): Cache
    {
        return Cache::factory(static::expectedEnum(), 60, ['key_prefix' => static::keyPrefix()] + static::connectionConfiguration());
    }

    final protected function getCache(): Cache
    {
        return $this->cache;
    }
}

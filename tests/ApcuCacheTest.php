<?php

declare(strict_types=1);

namespace CacheMultiLayer\Tests;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\ApcuCache;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\TypeCoercion;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * APCU unit test class implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
#[CoversClass(ApcuCache::class)]
#[CoversClass(Cache::class)]
#[CoversClass(TypeCoercion::class)]
final class ApcuCacheTest extends AbstractCache
{
    #[Override]
    public static function setUpBeforeClass(): void
    {
        if (!apcu_enabled()) {
            self::fail('[APCU] apc.enable_cli=1 is required to run the test suite');
        }

        parent::setUpBeforeClass();
    }

    #[Override]
    protected static function expectedEnum(): CacheEnum
    {
        return CacheEnum::APCU;
    }

    #[Override]
    protected static function connectionConfiguration(): array
    {
        return [];
    }

    #[Override]
    protected static function keyPrefix(): string
    {
        return 'pre_';
    }
}

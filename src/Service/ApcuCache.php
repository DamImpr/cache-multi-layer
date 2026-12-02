<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Interface\Cacheable;
use Override;

/**
 * APCU cache implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 *
 * @see Cache
 */
final class ApcuCache extends Cache
{
    /**
     * @param array<string,mixed> $configuration
     */
    protected function __construct(int $ttl, array $configuration = [])
    {
        parent::__construct($ttl, $configuration);
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        $success = true;
        $res = apcu_fetch($this->getEffectiveKey($key), $success);

        return true === $success ? TypeCoercion::toCacheValue($res) : null;
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        return apcu_store($this->getEffectiveKey($key), $val, $this->getTtlToUse($ttl));
    }

    #[Override]
    public function clear(string $key): bool
    {
        return apcu_delete($this->getEffectiveKey($key));
    }

    #[Override]
    public function clearAllCache(): bool
    {
        return apcu_clear_cache();
    }

    #[Override]
    public function decrement(string $key, ?int $ttl = null): int|false
    {
        $success = true;
        $res = apcu_dec($this->getEffectiveKey($key), 1, $success, $this->getTtlToUse($ttl));

        return true === $success ? $res : false;
    }

    #[Override]
    public function increment(string $key, ?int $ttl = null): int|false
    {
        $success = true;
        $res = apcu_inc($this->getEffectiveKey($key), 1, $success, $this->getTtlToUse($ttl));

        return true === $success ? $res : false;
    }

    #[Override]
    public function getRemainingTTL(string $key): ?int
    {
        $keyInfo = apcu_key_info($this->getEffectiveKey($key));
        if (null === $keyInfo) {
            return null;
        }

        $result = TypeCoercion::toInt($keyInfo['creation_time'] ?? null) + TypeCoercion::toInt($keyInfo['ttl'] ?? null) - time();
        if ($result < 0) {
            return null;
        }

        return $result;
    }

    #[Override]
    public function isConnected(): bool
    {
        return \extension_loaded('apcu');
    }

    #[Override]
    public function getEnum(): CacheEnum
    {
        return CacheEnum::APCU;
    }

    /**
     * @return list<string>
     */
    #[Override]
    protected function getMandatoryConfig(): array
    {
        return [];
    }

    #[Override]
    protected function checkInstanceIsCorrect(object $instance): bool
    {
        return false;
    }
}

<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Interface\Cacheable;
use Override;
use Redis;

/**
 * REDIS cache implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class RedisCache extends Cache
{
    private const array MANDATORY_KEYS = ['server_address'];

    private readonly Redis $redis;

    /**
     * @param array<string,mixed> $configuration
     */
    protected function __construct(int $ttl, array $configuration = [])
    {
        parent::__construct($ttl, $configuration);
        $instance = $configuration['instance'] ?? null;
        if ($instance instanceof Redis) {
            $this->redis = $instance;

            return;
        }

        $this->redis = new Redis();
        $host = TypeCoercion::toString($configuration['server_address'] ?? null);
        $port = TypeCoercion::toInt($configuration['port'] ?? 6379);
        $timeout = TypeCoercion::toFloat($configuration['timeout'] ?? 3);
        if (TypeCoercion::toBool($configuration['persistent'] ?? false)) {
            $this->redis->pconnect($host, $port, $timeout, TypeCoercion::toString($configuration['connection_id'] ?? 'app_redis_connection'));
        } else {
            $this->redis->connect($host, $port, $timeout);
        }
    }

    #[Override]
    public function decrement(string $key, ?int $ttl = null): int|false
    {
        $value = $this->redis->decr($this->getEffectiveKey($key));
        $this->expireIfNoTtl($key, $ttl);

        return \is_int($value) ? $value : false;
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        $val = $this->redis->get($this->getEffectiveKey($key));

        return \is_string($val) ? $this->decodeVal($val) : null;
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        $data = \is_array($val) ? $this->serializeValArray($val) : $this->serializeVal($val);

        // the reply of SETEX is not inspected (unchanged behaviour): connection errors surface as RedisException
        $this->redis->setex($this->getEffectiveKey($key), $this->getTtlToUse($ttl), json_encode($data));

        return true;
    }

    #[Override]
    public function increment(string $key, ?int $ttl = null): int|false
    {
        $value = $this->redis->incr($this->getEffectiveKey($key));
        $this->expireIfNoTtl($key, $ttl);

        return \is_int($value) ? $value : false;
    }

    #[Override]
    public function clear(string $key): bool
    {
        return (bool) $this->redis->del($this->getEffectiveKey($key));
    }

    #[Override]
    public function clearAllCache(): bool
    {
        return (bool) $this->redis->flushAll();
    }

    #[Override]
    public function getRemainingTTL(string $key): ?int
    {
        $ttl = $this->redis->ttl($this->getEffectiveKey($key));

        return \is_int($ttl) && $ttl >= 0 ? $ttl : null;
    }

    #[Override]
    public function isConnected(): bool
    {
        return (bool) $this->redis->ping();
    }

    #[Override]
    public function getEnum(): CacheEnum
    {
        return CacheEnum::REDIS;
    }

    /**
     * @return list<string>
     */
    #[Override]
    protected function getMandatoryConfig(): array
    {
        return self::MANDATORY_KEYS;
    }

    #[Override]
    protected function checkInstanceIsCorrect(object $instance): bool
    {
        return $instance instanceof Redis;
    }

    /**
     * Sets the expiration of a key created by an increment/decrement, which has no ttl yet.
     */
    private function expireIfNoTtl(string $key, ?int $ttl): void
    {
        if (\in_array($this->getRemainingTTL($key), [null, 0], strict: true)) {
            $this->redis->expire($this->getEffectiveKey($key), $this->getTtlToUse($ttl));
        }
    }
}

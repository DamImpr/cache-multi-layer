<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Interface\Cacheable;
use Override;
use Predis\Client as PredisClient;
use Predis\Response\ServerException;

/**
 * PREDIS cache implementation.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
final class PRedisCache extends Cache
{
    private const array MANDATORY_KEYS = ['server_address'];

    private readonly PredisClient $predisClient;

    /**
     * @param array<string,mixed> $configuration
     */
    protected function __construct(int $ttl, array $configuration = [])
    {
        parent::__construct($ttl, $configuration);
        $instance = $configuration['instance'] ?? null;
        if ($instance instanceof PredisClient) {
            $this->predisClient = $instance;

            return;
        }

        $this->predisClient = new PredisClient([
            'scheme' => $configuration['tcp'] ?? 'tcp',
            'host' => $configuration['server_address'] ?? null,
            'port' => $configuration['port'] ?? 6379,
            'password' => $configuration['password'] ?? '',
            'database' => $configuration['database'] ?? 0,
            'persistent' => $configuration['persistent'] ?? false,
            'conn_uid' => $configuration['connection_id'] ?? '',
        ]);
    }

    #[Override]
    public function decrement(string $key, ?int $ttl = null): int|false
    {
        try {
            $value = $this->predisClient->decr($this->getEffectiveKey($key));
        } catch (ServerException) {
            // value has not numeric value
            return false;
        }

        $this->expireIfNoTtl($key, $ttl);

        return $value;
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        $val = $this->predisClient->get($this->getEffectiveKey($key));

        return null === $val ? null : $this->decodeVal($val);
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        $data = \is_array($val) ? $this->serializeValArray($val) : $this->serializeVal($val);

        // the reply of SETEX is not inspected (unchanged behaviour): server errors surface as exceptions
        $this->predisClient->setex($this->getEffectiveKey($key), $this->getTtlToUse($ttl), json_encode($data));

        return true;
    }

    #[Override]
    public function increment(string $key, ?int $ttl = null): int|false
    {
        try {
            $value = $this->predisClient->incr($this->getEffectiveKey($key));
        } catch (ServerException) {
            // value has not numeric value
            return false;
        }

        $this->expireIfNoTtl($key, $ttl);

        return $value;
    }

    #[Override]
    public function clear(string $key): bool
    {
        return (bool) $this->predisClient->del($this->getEffectiveKey($key));
    }

    #[Override]
    public function clearAllCache(): bool
    {
        return 'OK' === TypeCoercion::toString($this->predisClient->flushall());
    }

    #[Override]
    public function getRemainingTTL(string $key): ?int
    {
        $ttl = $this->predisClient->ttl($this->getEffectiveKey($key));

        return $ttl >= 0 ? $ttl : null;
    }

    #[Override]
    public function isConnected(): bool
    {
        return null !== $this->predisClient->ping();
    }

    #[Override]
    public function getEnum(): CacheEnum
    {
        return CacheEnum::PREDIS;
    }

    #[Override]
    protected function checkInstanceIsCorrect(object $instance): bool
    {
        return $instance instanceof PredisClient;
    }

    /**
     * @return list<string>
     */
    #[Override]
    protected function getMandatoryConfig(): array
    {
        return self::MANDATORY_KEYS;
    }

    /**
     * Sets the expiration of a key created by an increment/decrement, which has no ttl yet.
     */
    private function expireIfNoTtl(string $key, ?int $ttl): void
    {
        if (\in_array($this->getRemainingTTL($key), [null, 0], strict: true)) {
            $this->predisClient->expire($this->getEffectiveKey($key), $this->getTtlToUse($ttl));
        }
    }
}

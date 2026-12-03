<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheConnectionException;
use CacheMultiLayer\Interface\Cacheable;
use Memcached;
use Override;

/**
 * MEMCACHED cache implementation, based on the php-memcached extension.
 *
 * Every entry is stored as an array holding the json encoded value ("data") and its expiration timestamp ("expires_at"),
 * since memcached does not expose the remaining ttl of a key.
 *
 * @author Stefano Perrini <perrini.stefano@gmail.com> aka La Matrigna
 */
final class MemcachedCache extends Cache
{
    private const array MANDATORY_KEYS = ['server_address'];

    private const string DEFAULT_PERSISTENT_ID = 'app_memcached_connection';

    /** Version reported by php-memcached for a server that cannot be reached. */
    private const string UNREACHABLE_SERVER_VERSION = '255.255.255';

    private readonly Memcached $memcached;

    /**
     * @param array<string,mixed> $configuration
     *
     * @throws CacheConnectionException if the server cannot be reached
     */
    protected function __construct(int $ttl, array $configuration = [])
    {
        parent::__construct($ttl, $configuration);
        $instance = $configuration['instance'] ?? null;
        if ($instance instanceof Memcached) {
            $this->memcached = $instance;
            // the compression of a client passed by the caller is changed only on explicit request
            if (\array_key_exists('compress', $configuration)) {
                $this->memcached->setOption(Memcached::OPT_COMPRESSION, TypeCoercion::toBool($configuration['compress']));
            }

            return;
        }

        $this->memcached = TypeCoercion::toBool($configuration['persistent'] ?? false)
            ? new Memcached(TypeCoercion::toString($configuration['connection_id'] ?? self::DEFAULT_PERSISTENT_ID))
            : new Memcached();
        // a persistent client keeps its server list between requests: the server is added only once
        if ([] === $this->memcached->getServerList()) {
            $this->memcached->addServer(
                TypeCoercion::toString($configuration['server_address'] ?? null),
                TypeCoercion::toInt($configuration['port'] ?? 11211),
            );
        }

        $this->memcached->setOption(Memcached::OPT_COMPRESSION, TypeCoercion::toBool($configuration['compress'] ?? false));
        if (!$this->isConnected()) {
            throw new CacheConnectionException('Connection not found');
        }
    }

    #[Override]
    public function clear(string $key): bool
    {
        return $this->memcached->delete($this->getEffectiveKey($key));
    }

    #[Override]
    public function clearAllCache(): bool
    {
        return $this->memcached->flush();
    }

    #[Override]
    public function decrement(string $key, ?int $ttl = null): int|false
    {
        return $this->addToValue($key, -1, $ttl);
    }

    /**
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    #[Override]
    public function get(string $key): int|float|string|Cacheable|array|null
    {
        $entry = $this->readEntry($key);
        if (null === $entry) {
            return null;
        }

        return $this->decodeVal(TypeCoercion::toString($entry['data'] ?? null));
    }

    #[Override]
    public function getEnum(): CacheEnum
    {
        return CacheEnum::MEMCACHED;
    }

    #[Override]
    public function getRemainingTTL(string $key): ?int
    {
        $entry = $this->readEntry($key);
        if (null === $entry) {
            return null;
        }

        $res = TypeCoercion::toInt($entry['expires_at'] ?? null) - time();

        return $res >= 0 ? $res : null;
    }

    #[Override]
    public function increment(string $key, ?int $ttl = null): int|false
    {
        return $this->addToValue($key, 1, $ttl);
    }

    #[Override]
    public function isConnected(): bool
    {
        $versions = $this->memcached->getVersion();

        return \is_array($versions) && [] !== $versions && !\in_array(self::UNREACHABLE_SERVER_VERSION, $versions, strict: true);
    }

    /**
     * @param int|float|string|Cacheable|array<mixed> $val
     */
    #[Override]
    public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool
    {
        $values = \is_array($val) ? $this->serializeValArray($val) : $this->serializeVal($val);
        $ttlToUse = $this->getTtlToUse($ttl);
        $entry = [
            'data' => json_encode($values), 'expires_at' => time() + $ttlToUse,
        ];

        return $this->memcached->set($this->getEffectiveKey($key), $entry, $ttlToUse);
    }

    #[Override]
    protected function checkInstanceIsCorrect(object $instance): bool
    {
        return $instance instanceof Memcached;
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
     * Adds a delta to a numeric value, keeping its remaining ttl; a missing key is created with the delta as value.
     *
     * @param -1|1 $delta
     */
    private function addToValue(string $key, int $delta, ?int $ttl): int|false
    {
        $entry = $this->readEntry($key);
        if (null === $entry) {
            $this->set($key, $delta, $ttl);

            return $delta;
        }

        $value = $entry['data'] ?? null;
        if (!is_numeric($value)) {
            return false;
        }

        $value += $delta;
        $entry['data'] = $value;
        // a key expired meanwhile has no remaining ttl: 0 means "never expires"
        $this->memcached->set($this->getEffectiveKey($key), $entry, $this->getRemainingTTL($key) ?? 0);

        return TypeCoercion::toInt($value);
    }

    /**
     * @return array<mixed>|null the stored entry, null if the key does not exist
     */
    private function readEntry(string $key): ?array
    {
        $entry = $this->memcached->get($this->getEffectiveKey($key));

        return \is_array($entry) && [] !== $entry ? $entry : null;
    }
}

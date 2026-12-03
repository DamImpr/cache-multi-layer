<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Exception\CacheMissingConfigurationException;
use CacheMultiLayer\Interface\Cacheable;
use InvalidArgumentException;
use TypeError;
use UnexpectedValueException;

/**
 * Service class representing a generic cache system.
 * The methods it offers allow you to save and retrieve a single object or an entire collection
 * passed as an array. Saving and retrieval occurs through the serialisation and deserialisation of an object, associating a key and TTL in seconds, which must be set when constructing the class.
 *
 * @author Damiano Improta <code@damianoimprota.it>
 */
abstract class Cache
{
    /** ttl in seconds to associate with the cache system. */
    private readonly int $ttl;

    private readonly string $prefixKey;

    /**
     * @param int                 $ttl           Time to live expressed in seconds
     * @param array<string,mixed> $configuration Parameters required for connecting a specific cache system
     *
     * @throws InvalidArgumentException           If the value of ttl is not a positive number
     * @throws CacheMissingConfigurationException If a particular cache system requires configurations that have not been passed in the specific array
     */
    protected function __construct(int $ttl, array $configuration = [])
    {
        if ($ttl <= 0) {
            throw new InvalidArgumentException('ttl must be a positive number');
        }

        $this->assertConfig($configuration);
        $this->ttl = $ttl;
        $this->prefixKey = TypeCoercion::toString($configuration['key_prefix'] ?? '');
    }

    public function getTtl(): int
    {
        return $this->ttl;
    }

    /**
     * Save data to cache.
     *
     * @param string                                  $key cache key
     * @param int|float|string|Cacheable|array<mixed> $val value to store
     * @param ?int                                    $ttl = null ttl to use, if the passed value is null, the value defined in the constructor is used
     *
     * @return bool true on success, false otherwise
     */
    abstract public function set(string $key, int|float|string|Cacheable|array $val, ?int $ttl = null): bool;

    /**
     * Read data from cache.
     *
     * @param string $key cache key
     *
     * @return int|float|string|Cacheable|array<mixed>|null the value read from the cache, null if nothing was found
     */
    abstract public function get(string $key): int|float|string|Cacheable|array|null;

    /**
     * get the remaining ttl of a key.
     *
     * @param string $key cache key
     *
     * @return ?int ttl remaining ttl, null if nothing was found
     */
    abstract public function getRemainingTTL(string $key): ?int;

    /**
     * Delete data using a key.
     *
     * @param string $key cache key
     *
     * @return bool true on success, false otherwise
     */
    abstract public function clear(string $key): bool;

    /**
     * Clear the entire cache.
     *
     * @return bool true on success, false otherwise
     */
    abstract public function clearAllCache(): bool;

    /**
     * Increase the value based on the key.
     *
     * @param string $key cache key
     * @param ?int   $ttl = null ttl to be used at the first increment, if the passed value is null, the value defined in the constructor is used
     *
     * @return int|false the new value, false if value is not numeric
     */
    abstract public function increment(string $key, ?int $ttl = null): int|false;

    /**
     * Decrease the value based on the key.
     *
     * @param string $key cache key
     * @param ?int   $ttl = null ttl to be used at the first decrement, if the passed value is null, the value defined in the constructor is used
     *
     * @return int|false the new value, false if value is not numeric
     */
    abstract public function decrement(string $key, ?int $ttl = null): int|false;

    /**
     * Check whether the connection to the cache is still active.
     *
     * @return bool true on success, false otherwise
     */
    abstract public function isConnected(): bool;

    /**
     * Enumeration associated with the instance.
     */
    abstract public function getEnum(): CacheEnum;

    /**
     * Factory method of a cache system, where through an enumeration
     * and the ttl to be associated, it returns the specific Cache class.
     * Even if specified as an integer, do not pass numbers, but use the CacheEnum constants.
     *
     * @param CacheEnum           $cacheEnum     the enumeration used to indicate the cache system, via the enumeration stored in the CacheEnum class
     * @param int                 $ttl           Time to live expressed in seconds
     * @param array<string,mixed> $configuration Parameters required for connecting a specific cache system
     *
     * @throws CacheMissingConfigurationException If a particular cache system requires configurations that have not been passed in the specific array
     *
     * @return Cache Cache system associated with enumeration
     */
    public static function factory(CacheEnum $cacheEnum, int $ttl, array $configuration = []): self
    {
        return match ($cacheEnum) {
            CacheEnum::APCU => new ApcuCache($ttl, $configuration),
            CacheEnum::REDIS => new RedisCache($ttl, $configuration),
            CacheEnum::PREDIS => new PRedisCache($ttl, $configuration),
            CacheEnum::MEMCACHED => new MemcachedCache($ttl, $configuration),
        };
    }

    /**
     * Returns the class type of the implemented cache as a string to check the type of any object passed as an instance.
     */
    abstract protected function checkInstanceIsCorrect(object $instance): bool;

    /**
     * Used in subclasses to check whether a ttl different from that of the constructor is defined in operations and use it, or use that of the constructor.
     *
     * @param ?int $ttl different to check
     *
     * @return int ttl to be used
     */
    protected function getTtlToUse(?int $ttl): int
    {
        return null === $ttl || $ttl < 0 ? $this->ttl : $ttl;
    }

    /**
     * Checks whether the necessary configurations for the cache are present.
     *
     * @param array<string,mixed> $configuration
     *
     * @throws CacheMissingConfigurationException if a configuration is missing
     */
    protected function assertConfig(array $configuration): void
    {
        $checkInstance = false;
        if (\array_key_exists('instance', $configuration)) {
            $checkInstance = \is_object($configuration['instance']) && $this->checkInstanceIsCorrect($configuration['instance']);
            if (!$checkInstance) {
                throw new CacheMissingConfigurationException('type instance missmatch');
            }
        }

        $mandatoryKeys = $this->getMandatoryConfig();
        if (!$checkInstance && [] !== array_diff($mandatoryKeys, array_keys($configuration))) {
            throw new CacheMissingConfigurationException(implode(',', $mandatoryKeys) . ' are mandatory configurations');
        }
    }

    /**
     * @return array<string> the necessary configurations
     */
    abstract protected function getMandatoryConfig(): array;

    /**
     * manages keys by adding the prefix set during configuration.
     *
     * @param string $key cache key
     *
     * @return string key to be used
     */
    protected function getEffectiveKey(string $key): string
    {
        return $this->prefixKey . $key;
    }

    /**
     * Manages primitive and object variables to save them in the cache.
     *
     * @param int|float|string|Cacheable|null $val value to be serialised
     *
     * @return int|float|string|array{__cacheable: int, __class: class-string<Cacheable>, __data: string}|null value serialized
     */
    final protected function serializeVal(int|float|string|Cacheable|null $val): int|float|string|array|null
    {
        if ($val instanceof Cacheable) {
            return ['__cacheable' => 1, '__class' => $val::class, '__data' => $val->serialize()];
        }

        return $val;
    }

    /**
     * Manages data read from the cache that has been handled using the appropriate methods for insertion.
     *
     * @param array<mixed> $val value to be unserialized
     *
     * @throws UnexpectedValueException if the data describes an object that is not a valid Cacheable
     *
     * @return array<mixed>|Cacheable value unserialized
     *
     * @see Cache::serializeVal
     * @see Cache::serializeValArray
     */
    final protected function unserializeVal(array $val): array|Cacheable
    {
        if (\array_key_exists('__cacheable', $val)) {
            $class = $val['__class'] ?? null;
            $data = $val['__data'] ?? null;
            if (!\is_string($class) || !is_a($class, Cacheable::class, allow_string: true) || !\is_string($data)) {
                throw new UnexpectedValueException('invalid serialized Cacheable');
            }

            $res = new $class();
            $res->unserialize($data);

            return $res;
        }

        $res = [];
        foreach ($val as $key => $value) {
            $res[$key] = \is_array($value) ? $this->unserializeVal($value) : $value;
        }

        return $res;
    }

    /**
     * Manages array variables to save them in the cache.
     *
     * @param array<mixed> $val to be serialized
     *
     * @throws TypeError if the array contains a value that cannot be stored
     *
     * @return array<mixed> serialized
     */
    final protected function serializeValArray(array $val): array
    {
        $res = [];
        foreach ($val as $key => $value) {
            $res[$key] = \is_array($value) ? $this->serializeValArray($value) : $this->serializeVal(TypeCoercion::toScalarOrCacheable($value));
        }

        return $res;
    }

    /**
     * Decodes a json payload written by {@see Cache::serializeVal()} or {@see Cache::serializeValArray()}.
     *
     * @throws UnexpectedValueException if the data describes an object that is not a valid Cacheable
     * @throws TypeError                if the payload contains a value the cache API cannot return
     *
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    final protected function decodeVal(string $json): int|float|string|Cacheable|array|null
    {
        $valDecoded = json_decode($json, associative: true);

        return \is_array($valDecoded) ? $this->unserializeVal($valDecoded) : TypeCoercion::toCacheValue($valDecoded);
    }
}

# Integrating damimpr/cache-multi-layer

Use this guide when adding cache reads, writes, configuration or integration tests to a PHP application. It describes the package version that ships this file. Check the version in the application's Composer lock file when upgrading.

## Choose and configure the backend

Install with `composer require damimpr/cache-multi-layer` and load Composer's autoloader through the application's bootstrap. This version requires PHP 8.3 or later and includes `predis/predis`. Declare the PHP extensions your application uses in its own Composer requirements so deployment checks cover them.

Create a single backend with `CacheMultiLayer\Service\Cache::factory($cacheEnum, $ttl, $configuration)`. Use cases of `CacheMultiLayer\Enum\CacheEnum`. The default TTL is a positive integer in seconds. Every backend accepts `key_prefix` (default empty string). The library concatenates it directly with the key, so include your own delimiter, for example `catalog:v2:`.

| Enum case | Runtime | Factory configuration |
| --- | --- | --- |
| `APCU` | `ext-apcu` | No server configuration. Enable APCu for the application's PHP SAPI. CLI tests need `apc.enable_cli=1`. The adapter's `isConnected()` checks whether the extension is loaded. |
| `REDIS` | `ext-redis` | Supply `server_address`, or a connected `Redis` object as `instance`. Connection options are `port` (6379), `timeout` (3 seconds), `persistent` (false) and `connection_id` (defaults to `app_redis_connection`). For authentication or database selection, configure the client before injecting it. |
| `PREDIS` | Bundled Composer dependency | Supply `server_address`, or a configured `Predis\Client` as `instance`. Options are `port` (6379), `tcp` (the connection scheme, default `tcp`), `password` (empty), `database` (0), `persistent` (false) and `connection_id` (empty). |
| `MEMCACHED` | `ext-memcached` | Supply `server_address`, or a configured `Memcached` client as `instance`. Options are `port` (11211), `persistent` (false), `connection_id` and `compress` (false for a new client). An explicit `compress` also changes the injected client's compression setting. |

For persistent Memcached connections, give each distinct endpoint or pool a distinct, stable `connection_id`. The default is shared (`app_memcached_connection`), and the adapter adds the configured server only when the persistent client's server list is empty. Reusing the ID can direct reads, writes and flushes to the first pool.

A missing required configuration key or an incompatible `instance` raises `CacheMultiLayer\Exception\CacheMissingConfigurationException`. An invalid default TTL raises `InvalidArgumentException`. The Memcached factory checks connectivity when it creates a client and can raise `CacheMultiLayer\Exception\CacheConnectionException`. Redis and Predis can propagate their own connection or command exceptions. Predis can defer the connection until the first command.

## Wire cache levels once

Build the cache in the application's service configuration and inject the resulting `Cache` or `CacheManager` into callers. A single backend needs only the factory. For multiple levels, append the highest-priority backend first. Here `$redisHost` comes from application configuration.

```php
use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;

$levels = new CacheConfiguration();
$levels->appendCacheLevel(CacheEnum::APCU, 10, ['key_prefix' => 'catalog:v2:']);
$levels->appendCacheLevel(CacheEnum::REDIS, 60, [
    'server_address' => $redisHost,
    'key_prefix' => 'catalog:v2:',
]);
$cache = CacheManager::factory($levels);
```

`appendCacheLevel()` constructs the backend immediately. The manager takes the configured list at construction. To append an already constructed backend, use `$cache->appendCache($backend)`. Both append methods return false for a duplicate enum case. Redis and Predis are distinct cases, so configure separate keyspaces if using both as levels against the same Redis server.

## Read, write and invalidate

- `get($key)` returns the first value found, or `null` on a miss. Test with `=== null` so cached values such as `0`, `''` and `[]` count as hits. On a hit in a lower level, the manager repopulates each higher level that missed. It caps the new TTL at the smaller of the higher level's default and the positive remaining TTL reported by the source. When the source reports zero or an unknown TTL, each higher level uses its own default.
- `set($key, $value, $ttl = null)` writes to every configured level. Omitting the override lets each level use its own default. A positive override applies to every level. A negative override selects the default. Use positive TTLs for portable expiration. Zero goes directly to the backend and Redis uses `SETEX`. Memcached treats expiration values above 30 days as absolute timestamps, and this adapter passes the TTL through directly.
- A normal manager returns false from `set()` when empty or when a level reports false. It continues after a false return. An exception can interrupt the loop after earlier levels have changed. The Redis and Predis adapters return true when their write command returns normally, without inspecting its reply. Treat cache writes as best effort when the application can reconstruct the value.
- Use `clear($key)` to invalidate one logical key across levels. The manager returns true when all levels report success. A level can report false for a key that has already expired. `clearAllCache()` ignores the application's key prefix. It clears the APCu cache, flushes the Memcached pool or sends Redis `FLUSHALL` across databases. Reserve it for dedicated stores.
- `increment($key, $ttl = null)` and `decrement($key, $ttl = null)` change integer counters by one. A missing key starts at 1 or -1 respectively. Check for failure with `=== false`, since zero is a valid result. The manager updates each level independently. Memcached uses a read followed by a write, so concurrent updates can be lost. Use a single atomic backend operation when the application requires an authoritative counter.

| Operation | Single `Cache` | `CacheManager` |
| --- | --- | --- |
| `getRemainingTTL($key)` | Seconds remaining or `null` when unavailable | Map of backend name to `int\|null` |
| `increment()`, `decrement()` | Updated integer or `false` | Map of backend name to `int\|false` |

Index the maps with the enum's name, for example `$result[CacheEnum::MEMCACHED->name]` when that level is configured. A single backend also exposes `getEnum()`, `getTtl()` (configured default) and `isConnected()`.

## Choose values that round-trip

Pass an integer, float, string, nested array or an object implementing `CacheMultiLayer\Interface\Cacheable`. Reserve top-level `null` for cache misses. Arrays may contain nulls. Represent booleans explicitly if their type matters across backends. APCu stores PHP values directly, while the remote adapters JSON-encode the payload. Use valid UTF-8 strings and finite numbers for remote payloads. Keep the reserved marker key `__cacheable` out of application arrays at every depth.

For a cacheable object, implement `serialize(): string` and `unserialize(string $serialized): void`. Remote adapters instantiate the stored class with zero arguments and then call `unserialize()`. Supply an autoloadable concrete class with a public constructor callable without arguments, or omit the constructor. Restore every field that callers use. Compare restored state in tests. Version the key prefix when changing the class name or payload incompatibly.

## Upgrade from php-memcache

Use `CacheEnum::MEMCACHED` and inject a `Memcached` instance when supplying an existing client. The deprecated `CacheEnum::MEMCACHE` constant resolves to the new case and keeps integer value 3. Manager result keys now use `MEMCACHED`. PHP's native serialized form of the old enum case requires migration if your application persisted it.

Treat existing server entries as a separate migration concern. Values written by the old driver can read as misses with the new driver, including compressed entries. Use a fresh versioned prefix during a rolling deployment and let reconstructible entries warm from the source of truth. Plan counter migration separately if a reset would change application behaviour.

## Verify the consumer integration

Use `CacheManager::factory(dryMode: true)` to exercise the application with caching disabled. Reads return `null`, writes and clears return true, and counter and remaining-TTL maps are empty. Construct the dry manager before building any backend when the test must run without services.

Exercise the chosen real backends on dedicated test instances. Cover a falsey cache hit, expiration, a round trip for each stored object type and invalidation. In a multilayer test, remove a key from the top level, read through the manager and check that the top level was repopulated with the intended TTL. For the consuming project, run its own test and static-analysis commands. The package's Docker and QA scripts belong to its source checkout.

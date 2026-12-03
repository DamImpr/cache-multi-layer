# Cache multi layer
PHP library used for fast management of a single cache system, or management of multiple systems with priority levels.

The management of a single system works like a mask and allows transparent use of the cache by abstracting which one you want to use.

Multi-level management is conceived as a vertical hierarchy, where the highest priority is at the top, and lower priorities are gradually lower down.
Write operations are performed on all levels.
Read operations are performed by reading from the cache system with the highest priority, and if the data is not found, the next system is read. Whenever a read from a system is successful, the cache systems with higher priority that did not return any value are updated.

The currently implemented caches are:

- Apcu
- Redis
- Predis (PHP client for Redis)
- Memcached

All cache systems support all primitive types (int, float, string) and instances of classes that implement the [Cacheable](src/Interface/Cacheable.php) interface.
Arrays are also supported, provided that the elements they contain are as described above.

## Install

```bash
composer require damimpr/cache-multi-layer
```

## Integration with AGENTS.md

The package includes an [integration guide for coding agents](AGENTS_MULTILAYERCACHE.md) covering backend configuration, cache levels, TTLs, invalidation, testing and migration from php-memcache. After installing a package version that includes the guide, add this instruction to the consuming project's root `AGENTS.md`:

```markdown
When working on code that uses damimpr/cache-multi-layer, read
`vendor/damimpr/cache-multi-layer/AGENTS_MULTILAYERCACHE.md` before making changes.
Use it to configure the backends and verify the integration with this project's tests.
```

The path above assumes Composer's default vendor directory. If your project uses a custom directory, adjust the path accordingly. If agents need the guide before dependencies are installed, copy it into the project, point the instruction at that copy and refresh it when updating the package.

## Usage examples

### Single cache

example with redis cache


```php

use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\Cache;

/*
 * creates the redis instance located on the host “redis-server” 
 * with a default TTL of 60 seconds 
 */ 
$cache = Cache::factory(CacheEnum::REDIS, 60, ['server_address' => 'redis-server']);


// set new value
$x = 8;
$key = 'test_key';
$res = $cache->set($key, $x);

// get
$y = $cache->get($key); // the value of $y is 8



//test with object

$foo = new Foo(); //Foo implements Cacheable
$foo->x = 5;
$keyFoo = 'key_foo';
$resFoo = $cache->set($keyFoo, $foo);
$fooCache = $cache->get($keyFoo);

$testEqual = $keyFoo === $foo; //$testEquals could be false
$testEqualX = $keyFoo->x === $foo->x; //testEqualX is true
```



### Multi cache level

Example with apcu cache used with maximum priority and redis cache used with lower priority

```php
use CacheMultiLayer\Enum\CacheEnum;
use CacheMultiLayer\Service\Cache;
use CacheMultiLayer\Service\CacheConfiguration;
use CacheMultiLayer\Service\CacheManager;

/*
 * creates the apcu instance as the highest priority cache and then
 * creates the redis instance located on the host ‘redis-server’ with a default TTL of 60 seconds with lower priority
 */
$cacheManager = CacheManager::factory();
$cacheManager->appendCache(Cache::factory(CacheEnum::APCU, 10));
$cacheManager->appendCache(Cache::factory(CacheEnum::REDIS, 65, ['server_address' => 'redis-server']));


// it's the same using cache configuration
 
$cacheConfiguration = new CacheConfiguration();
$cacheConfiguration->appendCacheLevel(CacheEnum::APCU, 10);
$cacheConfiguration->appendCacheLevel(CacheEnum::REDIS, 65, ['server_address' => 'redis-server']);
$cacheManager = CacheManager::factory($cacheConfiguration);


// set new value
$x = 8;
$key = 'test_key';
$res = $cacheManager->set($key, $x);

//wait 15 seconds
sleep(15); 


$y = $cacheManager->get($key); 
// the value of $y is 8 read from redis, and apcu, which had expired, has been refreshed
```

## Requirements

PHP >= 8.3. The extensions `apcu`, `redis` and `memcached` are needed only for the cache systems you use.

## Contribuiting

If you would like to contribute to this library, there is a [docker](https://docs.docker.com/engine/install/) you can use in development.

The docker image has been developed to execute commands, which are executable through the [commands](commands) file, and are listed below:
- ```bash
  bash commands test-sw # Running the phpunit test suite on PHP 8.3, 8.4 and 8.5
  ```
- ```bash
  bash commands qa # Check rector, php-cs-fixer and phpstan (level max) without changing files, on PHP 8.3, 8.4 and 8.5
  ```
- ```bash
  bash commands update-vendor # Update composer packages
  ```
- ```bash
  bash commands php-cs-fixer # Format the code according to the PSR-12 standard using php-cs-fixer
  ```
- ```bash
  bash commands rector # Run powerful php tool useful for refactoring
  ```
- ```bash
  bash commands phpstan # Run powerful php tool useful finding bugs 
  ```
- ```bash
  bash commands sh # Run the sh shell in the container
  ```
## Credits
Powerful tools used:
-  [php-cs-fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer) for standard PSR-12 code formatting
-  [rector](https://github.com/rectorphp/rector) for code refactoring
-  [phpstan](https://phpstan.org/) for finding bugs

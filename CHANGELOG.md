# Changelog


- [2025-11-01] DamImpr: reset changelog [#26](https://github.com/DamImpr/cache-multi-layer/pull/26) 

- [2025-11-01] DamImpr: Add CHANGELOG.md to export-ignore list [#27](https://github.com/DamImpr/cache-multi-layer/pull/27) 

- [2025-12-15] DamImpr: create different docker with different php version [#28](https://github.com/DamImpr/cache-multi-layer/pull/28) 

- [2025-12-15] DamImpr: create different docker with different php version [#28](https://github.com/DamImpr/cache-multi-layer/pull/28) 

- [2025-12-16] DamImpr: changelog wrote only on PR opened [#29](https://github.com/DamImpr/cache-multi-layer/pull/29) 

- [2025-12-22] DamImpr: Add tests directory to export-ignore in .gitattributes [#30](https://github.com/DamImpr/cache-multi-layer/pull/30) 

- [2026-01-05] DamImpr: add persistent connection redis [#31](https://github.com/DamImpr/cache-multi-layer/pull/31) 

- [2026-01-09] DamImpr: Redis and memcache cache, instance passed in construction [#32](https://github.com/DamImpr/cache-multi-layer/pull/32) 

- [2026-01-09] DamImpr: Instance configuration [#33](https://github.com/DamImpr/cache-multi-layer/pull/33) 

- [2026-01-12] DamImpr: redis cache with phpredis or predis [#34](https://github.com/DamImpr/cache-multi-layer/pull/34) 

- [2026-01-16] DamImpr: prefix key [#35](https://github.com/DamImpr/cache-multi-layer/pull/35) 

- [2026-01-16] DamImpr: hotfix null value [#36](https://github.com/DamImpr/cache-multi-layer/pull/36) 

- [2026-01-16] DamImpr: chore: update CHANGELOG for PR #36 [#37](https://github.com/DamImpr/cache-multi-layer/pull/37) 

- [2026-01-16] DamImpr: test method with depth array greater than 1 [#38](https://github.com/DamImpr/cache-multi-layer/pull/38) 

- [2026-03-25] DamImpr: Fix code review [#40](https://github.com/DamImpr/cache-multi-layer/pull/40) 

- [2026-05-31] DamImpr: Code review [#41](https://github.com/DamImpr/cache-multi-layer/pull/41) 

## Unreleased — `feature_memcached_and_improvements`

### Runtime and migration

- Raised the minimum PHP version from 8.2 to 8.3. Composer now lists the optional APCu, Redis and Memcached extensions alongside the backends that use them.
- Replaced `MemcacheCache` and `ext-memcache` with `MemcachedCache` and `ext-memcached`. Use `CacheEnum::MEMCACHED` and pass a configured `Memcached` client when injecting an instance. An injected client keeps its compression setting unless the configuration explicitly sets `compress`.
- Persistent Memcached clients accept a `connection_id` and reuse their server list. Assign a distinct ID to each endpoint or pool. Reusing the default ID across endpoints can route operations to the first server.
- Kept enum value `3` and deprecated `CacheEnum::MEMCACHE` as an alias. The case name is now `MEMCACHED`, including in manager counter and TTL result maps. Migrate persisted PHP-serialized copies of the old enum case before reading them with this version.
- Existing entries written by php-memcache can read as misses with php-memcached. During a rolling upgrade, use a versioned key prefix for reconstructible data and migrate counters separately if their values must survive the switch.
- Enabled strict types throughout the library, centralized conversions of configuration and backend values, and added validation when reconstructing serialized `Cacheable` objects. Invalid object metadata raises `UnexpectedValueException`.
- Made the concrete adapters, manager implementations, configuration class and library exceptions final. The dry-run manager now extends `CacheManager` directly. Update consumer subclasses and type checks that depend on the previous hierarchy.

### Development and distribution

- Raised PHPStan from level 5 to `max` and enabled strict, deprecation, PHPUnit and bleeding-edge rules. Expanded Rector and PHP CS Fixer checks for the source and tests.
- Upgraded to PHPUnit 12.5, added a strict PHPUnit configuration and consolidated shared backend and manager tests. Memcached tests exercise persistent connection reuse, injected-client compression, the deprecated enum alias and TTL preservation after an increment.
- Updated Docker to build the memcached extension and renamed the Compose service to `memcached-server`. The test command runs on PHP 8.3, 8.4 and 8.5 and reports failures across the matrix. Added `bash commands qa` and a pull-request workflow that checks Rector, PHP CS Fixer and PHPStan on all three versions.
- Added a consumer integration guide and a README example showing how to reference it from a project's `AGENTS.md`. [Integration guide](AGENTS_MULTILAYERCACHE.md)
- Expanded Git ignore rules for local tooling and generated files. Distribution archives omit repository metadata, development tooling, tests and the library's Composer lock file while retaining the integration guide.

<?php

declare(strict_types=1);

namespace CacheMultiLayer\Service;

use CacheMultiLayer\Interface\Cacheable;
use Stringable;
use TypeError;

/**
 * Narrows untyped values (configuration entries, data read from a cache backend) to native types,
 * reproducing the conversions PHP applies in coercive typing mode, so that the library behaves
 * exactly as it did before the adoption of strict_types.
 *
 * Nota per il proprietario della libreria: Volevo integrare quella che tu
 * schifi, schifi come la morte", ma non volendo aggiungere dipendenze
 * mi è sembrato giusto limitarmi a questa classe.
 *
 * @internal
 *
 * @author Stefano Perrini <perrini.stefano@gmail.com> aka La Matrigna
 */
final class TypeCoercion
{
    /**
     * @throws TypeError if the value cannot be represented as a string
     */
    public static function toString(mixed $value): string
    {
        return match (true) {
            \is_string($value) => $value,
            null === $value, \is_int($value), \is_float($value), \is_bool($value), $value instanceof Stringable => (string) $value,
            default => throw new TypeError(\sprintf('Expected a string, %s given', get_debug_type($value))),
        };
    }

    /**
     * @throws TypeError if the value cannot be represented as an integer
     */
    public static function toInt(mixed $value): int
    {
        return match (true) {
            \is_int($value) => $value,
            \is_float($value), \is_bool($value) => (int) $value,
            \is_string($value) && is_numeric($value) => (int) (float) $value,
            default => throw new TypeError(\sprintf('Expected an int, %s given', get_debug_type($value))),
        };
    }

    /**
     * @throws TypeError if the value cannot be represented as a float
     */
    public static function toFloat(mixed $value): float
    {
        return match (true) {
            \is_float($value) => $value,
            \is_int($value), \is_bool($value) => (float) $value,
            \is_string($value) && is_numeric($value) => (float) $value,
            default => throw new TypeError(\sprintf('Expected a float, %s given', get_debug_type($value))),
        };
    }

    /**
     * Truthiness of the value, as evaluated by a boolean expression.
     */
    public static function toBool(mixed $value): bool
    {
        return (bool) $value;
    }

    /**
     * Narrows a value read from a cache backend to the types the cache API can return.
     *
     * @throws TypeError if the value is of a type the cache API cannot return
     *
     * @return int|float|string|Cacheable|array<mixed>|null
     */
    public static function toCacheValue(mixed $value): int|float|string|Cacheable|array|null
    {
        return \is_array($value) ? $value : self::toScalarOrCacheable($value);
    }

    /**
     * Narrows a value to a scalar or a Cacheable, as a parameter typed int|float|string|Cacheable|null would accept it.
     *
     * @throws TypeError if the value is of a type that cannot be converted
     */
    public static function toScalarOrCacheable(mixed $value): int|float|string|Cacheable|null
    {
        return match (true) {
            null === $value, \is_int($value), \is_float($value), \is_string($value), $value instanceof Cacheable => $value,
            \is_bool($value) => (int) $value,
            $value instanceof Stringable => (string) $value,
            default => throw new TypeError(\sprintf('Unexpected value of type %s', get_debug_type($value))),
        };
    }
}

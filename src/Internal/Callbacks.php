<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use Closure;

/**
 * Invoke user callbacks in strict PHP scope and enforce their result types.
 *
 * @internal
 */
final class Callbacks
{
    private function __construct() {}

    /**
     * Give callbacks local copies of the entry variables. A by-reference
     * parameter must not rewrite the key/value used to build a collection.
     *
     * @template V
     * @template K of array-key
     * @template R
     * @param callable(V, K): R $callback
     * @param V $value
     * @param K $key
     * @return R
     */
    public static function apply(callable $callback, mixed $value, int|string $key): mixed
    {
        return $callback($value, $key);
    }

    /**
     * @template V
     * @template K of array-key
     * @template R
     * @param callable(R, V, K): R $reducer
     * @param R $accumulator
     * @param V $value
     * @param K $key
     * @return R
     */
    public static function reduce(callable $reducer, mixed $accumulator, mixed $value, int|string $key): mixed
    {
        return $reducer($accumulator, $value, $key);
    }

    /**
     * @template V
     * @template K of array-key
     * @param callable(V, K): bool $predicate
     * @param V $value
     * @param K $key
     */
    public static function predicate(callable $predicate, mixed $value, int|string $key): bool
    {
        return $predicate($value, $key);
    }

    /**
     * @template V
     * @param callable(V, V): int $compare
     * @param V $left
     * @param V $right
     */
    public static function compare(callable $compare, mixed $left, mixed $right): int
    {
        return $compare($left, $right);
    }

    /**
     * The outer closure is invoked by PHP's array sorting functions.
     * Its body invokes the actual comparator from this strict scope.
     *
     * @template V
     * @param callable(V, V): int $compare
     * @return Closure(V, V): int
     */
    public static function comparator(callable $compare): Closure
    {
        return static fn (mixed $left, mixed $right): int => $compare($left, $right);
    }

    /**
     * @template V
     * @template K of array-key
     * @template R
     * @param callable(V, K): iterable<mixed, R> $mapper
     * @param V $value
     * @param K $key
     * @return iterable<mixed, R>
     */
    public static function flatMap(callable $mapper, mixed $value, int|string $key): iterable
    {
        return $mapper($value, $key);
    }

    /**
     * @template K of array-key
     * @template V
     * @param callable(): iterable<K, V> $factory
     * @return iterable<K, V>
     */
    public static function source(callable $factory): iterable
    {
        return $factory();
    }
}

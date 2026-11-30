<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Find the first matching value; null is a valid result, not a missing marker.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Searchable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TValue
     * @throws \OutOfBoundsException If no matching element exists.
     */
    public function find(callable $predicate): mixed;
}

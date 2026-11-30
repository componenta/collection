<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Find the first matching entry's key, or null if none matches.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface KeySearchable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TKey|null
     */
    public function findKey(callable $predicate): int|string|null;
}

<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return two collections: matching entries, then nonmatching entries.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Partitionable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return array{static, static}
     */
    #[\NoDiscard]
    public function partition(callable $predicate): array;
}

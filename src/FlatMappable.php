<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Map each value to an iterable and concatenate its values into a reindexed sequence.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface FlatMappable
{
    /**
     * @template R
     * @param callable(TValue, TKey): iterable<mixed, R> $mapper
     * @return FlatMappable<int, R>&\Traversable<int, R>
     */
    #[\NoDiscard]
    public function flatMap(callable $mapper): FlatMappable&\Traversable;
}

<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Merge keyed entries with explicit right-hand overwrite.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Mergeable
{
    /**
     * @param iterable<TKey, TValue> $other
     * @return static
     * @throws \InvalidArgumentException If a key is not canonical.
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function merge(iterable $other): static;
}

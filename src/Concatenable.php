<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Append entries in traversal order, respecting the receiver's key semantics.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Concatenable
{
    /**
     * @param iterable<TKey, TValue> $other
     * @return static
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function concat(iterable $other): static;
}

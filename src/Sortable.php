<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Stable ordering according to a caller-supplied comparator.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Sortable
{
    /**
     * @param callable(TValue, TValue): int $compare
     * @return static
     */
    #[\NoDiscard]
    public function sort(callable $compare): static;

    /**
     * @template S
     * @param callable(TValue, TKey): S $selector
     * @param callable(S, S): int $compare
     * @return static
     */
    #[\NoDiscard]
    public function sortBy(callable $selector, callable $compare): static;
}

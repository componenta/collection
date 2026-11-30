<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Select matching entries; preserve the receiver's value type and collection semantics.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Filterable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function filter(callable $predicate): static;
}

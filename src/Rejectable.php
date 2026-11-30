<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Select entries for which the predicate is false.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Rejectable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    #[\NoDiscard]
    public function reject(callable $predicate): static;
}

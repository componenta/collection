<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Test predicates with short-circuit evaluation; empty sequences satisfy every/none.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Quantifiable
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function some(callable $predicate): bool;

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function every(callable $predicate): bool;

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function none(callable $predicate): bool;
}

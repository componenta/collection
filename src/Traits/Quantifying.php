<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

/**
 * Short-circuit predicate evaluation with vacuous truth for empty input.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Quantifying
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /** @param callable(TValue, TKey): bool $predicate */
    public function some(callable $predicate): bool
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                return true;
            }
        }

        return false;
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function every(callable $predicate): bool
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            if (!Callbacks::predicate($predicate, $value, $key)) {
                return false;
            }
        }

        return true;
    }

    /** @param callable(TValue, TKey): bool $predicate */
    public function none(callable $predicate): bool
    {
        return !$this->some($predicate);
    }
}

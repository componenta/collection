<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

/**
 * Short-circuit value search, including matching null values.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Finding
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TValue
     * @throws \OutOfBoundsException If no matching element exists.
     */
    public function find(callable $predicate): mixed
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                return $value;
            }
        }

        throw new \OutOfBoundsException('No matching element.');
    }
}

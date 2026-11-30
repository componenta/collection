<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

/**
 * Single-pass reduction; the receiver supplies its traversal source.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Reducing
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /**
     * @template R
     * @param callable(R, TValue, TKey): R $reducer
     * @param R $initial
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            $initial = Callbacks::reduce($reducer, $initial, $value, $key);
        }

        return $initial;
    }
}

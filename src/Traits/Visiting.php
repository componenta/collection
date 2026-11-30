<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

/**
 * Single-pass visitation.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Visiting
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /** @param callable(TValue, TKey): void $consumer */
    public function each(callable $consumer): void
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            $consumer($value, $key);
        }
    }
}

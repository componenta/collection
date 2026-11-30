<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

/**
 * Read one entry without exhausting the source.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait ReadingFirst
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /**
     * @return TValue
     * @throws \UnderflowException If the sequence is empty.
     */
    public function first(): mixed
    {
        foreach ($this->itemsForTraversal() as $value) {
            return $value;
        }

        throw new \UnderflowException('Empty collection.');
    }
}

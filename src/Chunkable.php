<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Split a finite collection into nonempty chunks in traversal order.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Chunkable
{
    /**
     * @return CollectionInterface<int, CollectionInterface<TKey, TValue>>
     * @throws \InvalidArgumentException If size is not positive.
     */
    #[\NoDiscard]
    public function chunk(int $size): CollectionInterface;
}

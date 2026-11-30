<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Produce a deferred, repeatable view over the finite collection.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface LazyConvertible
{
    /**
     * @return \Traversable<TKey, TValue>
     */
    public function lazy(): \Traversable;
}

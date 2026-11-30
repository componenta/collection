<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Group values by canonical selected keys in first-seen group order.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Groupable
{
    /**
     * @template K of array-key
     * @param callable(TValue, TKey): K $selector
     * @return CollectionInterface<K, CollectionInterface<TKey, TValue>>
     * @throws \InvalidArgumentException If a key is not canonical.
     */
    #[\NoDiscard]
    public function groupBy(callable $selector): CollectionInterface;
}

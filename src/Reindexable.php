<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return a finite keyed collection with zero-based integer keys.
 *
 * @template-covariant TValue
 */
interface Reindexable
{
    /**
     * @return CollectionInterface<int, TValue>
     */
    #[\NoDiscard]
    public function reindexed(): CollectionInterface;
}

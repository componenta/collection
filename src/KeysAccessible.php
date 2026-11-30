<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Expose the keys in traversal order as a reindexed sequence.
 *
 * @template-covariant TKey of array-key
 */
interface KeysAccessible
{
    /**
     * @return iterable<int, TKey>
     */
    public function keys(): iterable;
}

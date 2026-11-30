<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Expose the values in traversal order as a reindexed sequence.
 *
 * @template-covariant TValue
 */
interface ValuesAccessible
{
    /**
     * @return iterable<int, TValue>
     */
    public function values(): iterable;
}

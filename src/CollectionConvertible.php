<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Expose the list as a finite keyed collection.
 *
 * @template-covariant TValue
 */
interface CollectionConvertible
{
    /**
     * @return CollectionInterface<int, TValue>
     */
    public function toCollection(): CollectionInterface;
}

<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Materialize a finite sequence as a keyed collection or a list.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Collectable
{
    /**
     * @return CollectionInterface<TKey, TValue>
     */
    public function collect(): CollectionInterface;

    /**
     * @return CollectionInterface<int, TValue>
     */
    public function collectList(): CollectionInterface;
}

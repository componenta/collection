<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Visit every element in traversal order.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Visitable
{
    /**
     * @param callable(TValue, TKey): void $consumer
     */
    public function each(callable $consumer): void;
}

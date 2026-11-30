<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Visit every element in traversal order.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Visitable
{
    /**
     * @param callable(TValue, TKey): void $consumer
     */
    public function each(callable $consumer): void;
}

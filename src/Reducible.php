<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Fold values in traversal order with an explicit initial accumulator.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Reducible
{
    /**
     * @template R
     * @param callable(R, TValue, TKey): R $reducer
     * @param R $initial
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed;
}

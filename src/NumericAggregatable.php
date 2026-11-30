<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Aggregate finite native numbers, directly or through a numeric selector.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface NumericAggregatable
{
    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws \Componenta\Number\Exception\InvalidNumberException|\Componenta\Number\Exception\NumberOverflowException
     */
    public function sum(?callable $selector = null): int|float;

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws \Componenta\Number\Exception\NumberExceptionInterface
     */
    public function product(?callable $selector = null, int $maxCoefficientBits = \Componenta\Number\NumericAggregate::DEFAULT_MAX_PRODUCT_BITS): int|float;

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws \Componenta\Number\Exception\NumberExceptionInterface
     */
    public function average(?callable $selector = null): float;
}

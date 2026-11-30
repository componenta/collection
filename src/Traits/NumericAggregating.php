<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

use Componenta\Number\NumericAggregate;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\Exception\NumberDomainException;
use Componenta\Number\Exception\NumberOverflowException;
use Componenta\Number\Exception\NumberResourceLimitException;
use Generator;

/**
 * Delegate numeric terminal operations to Componenta Number.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait NumericAggregating
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws InvalidNumberException|NumberOverflowException
     */
    public function sum(?callable $selector = null): int|float
    {
        return NumericAggregate::sum($selector === null ? $this->itemsForTraversal() : $this->projectNumbers($selector));
    }

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws InvalidNumberException|NumberDomainException|NumberOverflowException|NumberResourceLimitException
     */
    public function product(
        ?callable $selector = null,
        int $maxCoefficientBits = NumericAggregate::DEFAULT_MAX_PRODUCT_BITS,
    ): int|float {
        return NumericAggregate::product(
            $selector === null ? $this->itemsForTraversal() : $this->projectNumbers($selector),
            $maxCoefficientBits,
        );
    }

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws InvalidNumberException|NumberDomainException|NumberResourceLimitException
     */
    public function average(?callable $selector = null): float
    {
        return NumericAggregate::average($selector === null ? $this->itemsForTraversal() : $this->projectNumbers($selector));
    }

    /**
     * No intermediate collection is built; the selector runs once per item.
     *
     * @param callable(TValue, TKey): (int|float) $selector
     * @return Generator<int, int|float>
     */
    private function projectNumbers(callable $selector): Generator
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            yield Callbacks::apply($selector, $value, $key);
        }
    }
}

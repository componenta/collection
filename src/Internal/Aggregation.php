<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use Componenta\Number\NumericAggregate;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\Exception\NumberDomainException;
use Componenta\Number\Exception\NumberOverflowException;
use Componenta\Number\Exception\NumberResourceLimitException;
use Generator;
use Traversable;
use UnderflowException;

/**
 * Shared terminal aggregation; arithmetic always belongs to Number.
 *
 * @internal
 * @template TKey of array-key
 * @template TValue
 */
trait Aggregation
{
    /** @return Traversable<TKey, TValue> */
    abstract public function getIterator(): Traversable;

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws InvalidNumberException|NumberOverflowException
     */
    public function sum(?callable $selector = null): int|float
    {
        return NumericAggregate::sum($selector === null ? $this->getIterator() : $this->projectNumbers($selector));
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
            $selector === null ? $this->getIterator() : $this->projectNumbers($selector),
            $maxCoefficientBits,
        );
    }

    /**
     * @param (callable(TValue, TKey): (int|float))|null $selector
     * @throws InvalidNumberException|NumberDomainException|NumberResourceLimitException
     */
    public function average(?callable $selector = null): float
    {
        return NumericAggregate::average($selector === null ? $this->getIterator() : $this->projectNumbers($selector));
    }

    /**
     * Without a comparator, use exact native numeric ordering.
     * With a comparator, return the first minimum element of any type.
     *
     * @param (callable(TValue, TValue): int)|null $compare
     * @return ($compare is null ? int|float : TValue)
     * @throws InvalidNumberException|NumberDomainException|UnderflowException
     */
    public function min(?callable $compare = null): mixed
    {
        return $compare === null
            ? NumericAggregate::min($this->getIterator())
            : $this->extremumBy($compare, false);
    }

    /**
     * Without a comparator, use exact native numeric ordering.
     * With a comparator, return the first maximum element of any type.
     *
     * @param (callable(TValue, TValue): int)|null $compare
     * @return ($compare is null ? int|float : TValue)
     * @throws InvalidNumberException|NumberDomainException|UnderflowException
     */
    public function max(?callable $compare = null): mixed
    {
        return $compare === null
            ? NumericAggregate::max($this->getIterator())
            : $this->extremumBy($compare, true);
    }

    /**
     * No intermediate collection is built; the selector runs once per item.
     *
     * @param callable(TValue, TKey): (int|float) $selector
     * @return Generator<int, int|float>
     */
    private function projectNumbers(callable $selector): Generator
    {
        foreach ($this->getIterator() as $key => $value) {
            yield $selector($value, $key);
        }
    }

    /**
     * A separate presence marker allows null to be a valid candidate.
     * Comparators may return any negative or positive integer.
     *
     * @param callable(TValue, TValue): int $compare
     * @return TValue
     * @throws UnderflowException
     */
    private function extremumBy(callable $compare, bool $maximum): mixed
    {
        /** @var array{}|array{TValue} $best */
        $best = [];
        foreach ($this->getIterator() as $value) {
            if ($best === []) {
                $best = [$value];
                continue;
            }

            $order = Callbacks::compare($compare, $value, $best[0]);
            if ($maximum ? $order > 0 : $order < 0) {
                $best = [$value];
            }
        }

        if ($best === []) {
            throw new UnderflowException('Empty collection.');
        }

        return $best[0];
    }
}

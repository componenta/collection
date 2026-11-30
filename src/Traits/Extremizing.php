<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Number\NumericAggregate;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\Exception\NumberDomainException;
use UnderflowException;
use Componenta\Collection\Internal\Callbacks;

/**
 * Provide exact numeric extrema or generic comparator-based extrema.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait Extremizing
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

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
            ? NumericAggregate::min($this->itemsForTraversal())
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
            ? NumericAggregate::max($this->itemsForTraversal())
            : $this->extremumBy($compare, true);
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
        foreach ($this->itemsForTraversal() as $value) {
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

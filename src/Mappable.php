<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Transform values without constraining the output to the original generic value type.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface Mappable
{
    /**
     * @template R
     * @param callable(TValue, TKey): R $mapper
     * @return Mappable<TKey, R>&\Traversable<TKey, R>
     */
    #[\NoDiscard]
    public function map(callable $mapper): Mappable&\Traversable;

    /**
     * @template R
     * @param ValueConstraint<R> $constraint
     * @param callable(TValue, TKey): mixed $mapper
     * @return Mappable<TKey, R>&\Traversable<TKey, R>
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function mapTo(ValueConstraint $constraint, callable $mapper): Mappable&\Traversable;
}

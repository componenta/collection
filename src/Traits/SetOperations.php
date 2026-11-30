<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

/**
 * Set-like value filtering with strict equality; other keys are ignored.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait SetOperations
{
    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return static
     */
    abstract public function filter(callable $predicate): static;

    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    #[\NoDiscard]
    public function intersect(iterable $other): static
    {
        $values = iterator_to_array($other, false);

        return $this->filter(static fn (mixed $value): bool => in_array($value, $values, true));
    }

    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    #[\NoDiscard]
    public function diff(iterable $other): static
    {
        $values = iterator_to_array($other, false);

        return $this->filter(static fn (mixed $value): bool => !in_array($value, $values, true));
    }
}

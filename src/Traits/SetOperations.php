<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\StrictValueIndex;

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
        return $this->filterByMembership($other, false);
    }

    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    #[\NoDiscard]
    public function diff(iterable $other): static
    {
        return $this->filterByMembership($other, true);
    }

    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    private function filterByMembership(iterable $other, bool $exclude): static
    {
        if (is_array($other) && count($other) <= 16) {
            // Snapshot by value, even if the input array has reference
            // elements. A custom filter may run after the input changes.
            $snapshot = [];
            foreach ($other as $value) {
                $snapshot[] = $value;
            }

            $predicate = static fn (mixed $value): bool => in_array($value, $snapshot, true) !== $exclude;
        } else {
            $index = new StrictValueIndex();
            foreach ($other as $value) {
                $index->add($value);
            }

            $predicate = static fn (mixed $value): bool => $index->contains($value) !== $exclude;
        }

        // Dispatch through the receiver exactly once, regardless of the
        // membership strategy. Custom filters may have observable effects.
        return $this->filter($predicate);
    }
}

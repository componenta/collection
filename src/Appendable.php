<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Append one or many values to a list, preserving existing order.
 *
 * @template TValue
 */
interface Appendable
{
    /**
     * @param TValue $value
     * @return static
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function withAdded(mixed $value): static;

    /**
     * @param iterable<mixed, TValue> $items
     * @return static
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function withAddedAll(iterable $items): static;
}

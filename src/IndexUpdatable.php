<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return a list with an existing index replaced or removed; removal reindexes.
 *
 * @template TValue
 */
interface IndexUpdatable
{
    /**
     * @param TValue $value
     * @return static
     * @throws \OutOfBoundsException If the index is absent.
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function with(int $index, mixed $value): static;

    /**
     * @return static
     */
    #[\NoDiscard]
    public function without(int $index): static;
}

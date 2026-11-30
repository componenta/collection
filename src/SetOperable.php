<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Filter by strict membership in another iterable; preserve receiver order and occurrences.
 */
interface SetOperable
{
    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    #[\NoDiscard]
    public function intersect(iterable $other): static;

    /**
     * @param iterable<mixed, mixed> $other
     * @return static
     */
    #[\NoDiscard]
    public function diff(iterable $other): static;
}

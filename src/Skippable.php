<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Discard the given number of leading entries.
 */
interface Skippable
{
    /**
     * @return static
     * @throws \InvalidArgumentException If the count is negative.
     */
    #[\NoDiscard]
    public function skip(int $count): static;
}

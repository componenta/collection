<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Select at most the given number of leading entries; zero selects none.
 */
interface Takeable
{
    /**
     * @return static
     * @throws \InvalidArgumentException If the count is negative.
     */
    #[\NoDiscard]
    public function take(int $count): static;
}

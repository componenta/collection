<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return an empty collection while retaining the receiver's constraints.
 */
interface Clearable
{
    /**
     * @return static
     */
    #[\NoDiscard]
    public function clear(): static;
}

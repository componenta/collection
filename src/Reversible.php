<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Reverse traversal order without changing values.
 */
interface Reversible
{
    /**
     * @return static
     */
    #[\NoDiscard]
    public function reverse(): static;
}

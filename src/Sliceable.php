<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Select a finite positional slice using PHP array_slice offset and length semantics.
 */
interface Sliceable
{
    /**
     * @return static
     */
    #[\NoDiscard]
    public function slice(int $offset, ?int $length = null): static;
}

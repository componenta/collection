<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Read the first value in traversal order.
 *
 * @template-covariant TValue
 */
interface FirstReadable
{
    /**
     * @return TValue
     * @throws \UnderflowException If the sequence is empty.
     */
    public function first(): mixed;
}

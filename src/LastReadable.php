<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Read the last value in a finite collection.
 *
 * @template-covariant TValue
 */
interface LastReadable
{
    /**
     * @return TValue
     * @throws \UnderflowException If the sequence is empty.
     */
    public function last(): mixed;
}

<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Materialize values as a zero-based list.
 *
 * @template-covariant TValue
 */
interface ListConvertible
{
    /**
     * @return list<TValue>
     */
    public function toList(): array;
}

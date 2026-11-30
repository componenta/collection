<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Access existing integer indices without confusing null with absence.
 *
 * @template-covariant TValue
 */
interface IndexAccessible
{
    public function has(int $index): bool;

    /**
     * @return TValue
     * @throws \OutOfBoundsException If absent.
     */
    public function get(int $index): mixed;

    /**
     * @template D
     * @param D $default
     * @return TValue|D
     */
    public function getOrDefault(int $index, mixed $default = null): mixed;
}

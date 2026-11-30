<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Access existing canonical keys without confusing null with absence.
 *
 * @template-covariant TValue
 */
interface KeyAccessible
{
    public function has(int|string $key): bool;

    /**
     * @return TValue
     * @throws \OutOfBoundsException If absent.
     */
    public function get(int|string $key): mixed;

    /**
     * @template D
     * @param D $default
     * @return TValue|D
     */
    public function getOrDefault(int|string $key, mixed $default = null): mixed;
}

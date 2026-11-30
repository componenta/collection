<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Return a keyed collection with an inserted/replaced key or a removed key.
 *
 * @template TKey of array-key
 * @template TValue
 */
interface KeyUpdatable
{
    /**
     * @param TKey $key
     * @param TValue $value
     * @return static
     * @throws \InvalidArgumentException If a key is not canonical.
     * @throws TypeMismatchException If a value violates a runtime constraint.
     */
    #[\NoDiscard]
    public function with(int|string $key, mixed $value): static;

    /**
     * @return static
     * @throws \InvalidArgumentException If a key is not canonical.
     */
    #[\NoDiscard]
    public function without(int|string $key): static;
}

<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Retain the first occurrence of each distinct value or selected identity.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Deduplicatable
{
    /**
     * @return static
     */
    #[\NoDiscard]
    public function unique(): static;

    /**
     * @param callable(TValue, TKey): array-key $selector
     * @return static
     * @throws \InvalidArgumentException If a key is not canonical.
     */
    #[\NoDiscard]
    public function uniqueBy(callable $selector): static;
}

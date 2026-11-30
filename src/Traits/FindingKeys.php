<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

use Componenta\Collection\Internal\Callbacks;

/**
 * Short-circuit key search.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait FindingKeys
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    /**
     * @param callable(TValue, TKey): bool $predicate
     * @return TKey|null
     */
    public function findKey(callable $predicate): int|string|null
    {
        foreach ($this->itemsForTraversal() as $key => $value) {
            if (Callbacks::predicate($predicate, $value, $key)) {
                return $key;
            }
        }

        return null;
    }
}

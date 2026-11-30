<?php

declare(strict_types=1);

namespace Componenta\Collection\Traits;

/**
 * Strict membership for array-backed or deferred sources.
 *
 * @template TKey of array-key
 * @template TValue
 */
trait CheckingContainment
{
    /** @return iterable<TKey, TValue> */
    abstract protected function itemsForTraversal(): iterable;

    public function contains(mixed $value): bool
    {
        $items = $this->itemsForTraversal();
        if (is_array($items)) {
            return in_array($value, $items, true);
        }

        foreach ($items as $item) {
            if ($item === $value) {
                return true;
            }
        }

        return false;
    }
}

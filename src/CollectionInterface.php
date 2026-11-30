<?php

declare(strict_types=1);

namespace Componenta\Collection;

use Componenta\Arrayable\Arrayable;
use Countable;
use IteratorAggregate;

/**
 * Read-only, finite collection. Iteration order equals array order.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 * @extends IteratorAggregate<TKey, TValue>
 */
interface CollectionInterface extends IteratorAggregate, Countable, Arrayable
{
    /** @return array<TKey, TValue> */
    public function toArray(): array;

    public function isEmpty(): bool;
}

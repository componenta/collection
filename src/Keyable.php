<?php

declare(strict_types=1);

namespace Componenta\Collection;

/**
 * Re-key a finite sequence by a selector; reject duplicate selected keys.
 *
 * @template-covariant TKey of array-key
 * @template-covariant TValue
 */
interface Keyable
{
    /**
     * @template K of array-key
     * @param callable(TValue, TKey): K $selector
     * @return CollectionInterface<K, TValue>
     * @throws \InvalidArgumentException If a key is not canonical.
     * @throws DuplicateKeyException If two values select the same key.
     */
    #[\NoDiscard]
    public function keyBy(callable $selector): CollectionInterface;
}

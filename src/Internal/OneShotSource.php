<?php

declare(strict_types=1);

namespace Componenta\Collection\Internal;

use LogicException;

/**
 * Single acquisition of an iterable; release ownership on acquisition.
 *
 * @internal
 * @template TKey of array-key
 * @template TValue
 */
final class OneShotSource
{
    /** @var iterable<TKey, TValue>|null */
    private ?iterable $source;

    /** @param iterable<TKey, TValue> $source */
    public function __construct(iterable $source)
    {
        $this->source = $source;
    }

    /** @return iterable<TKey, TValue> */
    public function acquire(): iterable
    {
        $source = $this->source ?? throw new LogicException('This source can only be traversed once.');
        $this->source = null;

        return $source;
    }
}
